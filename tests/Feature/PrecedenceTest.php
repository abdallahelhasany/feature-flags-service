<?php

namespace Tests\Feature;

use App\Actions\Flags\SetKillSwitch;
use App\Facades\Flags;
use App\Flags\Reason;
use App\Models\FeatureFlag;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesFlags;
use Tests\TestCase;

class PrecedenceTest extends TestCase
{
    use CreatesFlags;
    use RefreshDatabase;

    private Tenant $tenant;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create(['plan' => 'pro']);
        $this->user = User::factory()->create(['tenant_id' => $this->tenant->id, 'country' => 'EG']);
    }

    private function kill(string $key, bool $on = true): void
    {
        app(SetKillSwitch::class)->handle(FeatureFlag::where('key', $key)->firstOrFail(), $on, User::factory()->admin()->create());
    }

    public function test_kill_switch_beats_a_full_rollout(): void
    {
        $this->makeFlag('beta', ['rollout_percentage' => 100]);
        $this->assertTrue(Flags::active('beta', $this->user));

        $this->kill('beta');

        $evaluation = Flags::evaluate('beta', $this->user);
        $this->assertFalse($evaluation->enabled);
        $this->assertSame(Reason::KillSwitch, $evaluation->reason);
    }

    public function test_kill_switch_beats_user_overrides_tenant_overrides_and_rules(): void
    {
        $this->makeFlag('beta', [
            'rollout_percentage' => 100,
            'user_targets' => [$this->user->id => true],
            'tenant_targets' => [$this->tenant->id => true],
            'rules' => [$this->rule('country', 'equals', 'EG')],
        ]);

        $this->kill('beta');

        $this->assertFalse(Flags::active('beta', $this->user));
        $this->assertSame(Reason::KillSwitch, Flags::evaluate('beta', $this->user)->reason);
    }

    public function test_turning_the_kill_switch_off_restores_the_configured_behaviour(): void
    {
        $this->makeFlag('beta', ['rollout_percentage' => 100]);

        $this->kill('beta');
        $this->assertFalse(Flags::active('beta', $this->user));

        $this->kill('beta', false);
        $this->assertTrue(Flags::active('beta', $this->user));
    }

    public function test_a_disabled_flag_is_off_even_with_overrides_and_full_rollout(): void
    {
        $this->makeFlag('beta', [
            'enabled' => false,
            'rollout_percentage' => 100,
            'user_targets' => [$this->user->id => true],
        ]);

        $this->assertFalse(Flags::active('beta', $this->user));
        $this->assertSame(Reason::Disabled, Flags::evaluate('beta', $this->user)->reason);
    }

    public function test_user_override_beats_tenant_override(): void
    {
        $this->makeFlag('on-for-user', [
            'user_targets' => [$this->user->id => true],
            'tenant_targets' => [$this->tenant->id => false],
        ]);
        $this->makeFlag('off-for-user', [
            'user_targets' => [$this->user->id => false],
            'tenant_targets' => [$this->tenant->id => true],
        ]);

        $this->assertTrue(Flags::active('on-for-user', $this->user));
        $this->assertSame(Reason::UserTarget, Flags::evaluate('on-for-user', $this->user)->reason);
        $this->assertFalse(Flags::active('off-for-user', $this->user));
    }

    public function test_user_deny_beats_a_full_rollout(): void
    {
        $this->makeFlag('beta', ['rollout_percentage' => 100, 'user_targets' => [$this->user->id => false]]);

        $other = User::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->assertFalse(Flags::active('beta', $this->user));
        $this->assertTrue(Flags::active('beta', $other));
    }

    public function test_tenant_override_beats_rules_and_rollout(): void
    {
        $this->makeFlag('deny-tenant', [
            'rollout_percentage' => 100,
            'tenant_targets' => [$this->tenant->id => false],
            'rules' => [$this->rule('country', 'equals', 'EG', true)],
        ]);
        $this->makeFlag('allow-tenant', [
            'rollout_percentage' => 0,
            'tenant_targets' => [$this->tenant->id => true],
            'rules' => [$this->rule('country', 'equals', 'EG', false)],
        ]);

        $this->assertFalse(Flags::active('deny-tenant', $this->user));
        $this->assertSame(Reason::TenantTarget, Flags::evaluate('deny-tenant', $this->user)->reason);
        $this->assertTrue(Flags::active('allow-tenant', $this->user));
    }

    public function test_attribute_rule_beats_rollout_in_both_directions(): void
    {
        $this->makeFlag('rule-off', ['rollout_percentage' => 100, 'rules' => [$this->rule('plan', 'equals', 'pro', false)]]);
        $this->makeFlag('rule-on', ['rollout_percentage' => 0, 'rules' => [$this->rule('plan', 'equals', 'pro', true)]]);

        $this->assertFalse(Flags::active('rule-off', $this->user));
        $this->assertTrue(Flags::active('rule-on', $this->user));
        $this->assertSame(Reason::AttributeRule, Flags::evaluate('rule-on', $this->user)->reason);
    }

    public function test_the_first_matching_rule_decides(): void
    {
        $this->makeFlag('ordered', ['rules' => [
            $this->rule('country', 'equals', 'DE', true),
            $this->rule('country', 'equals', 'EG', false),
            $this->rule('plan', 'equals', 'pro', true),
        ]]);

        $this->assertFalse(Flags::active('ordered', $this->user));
    }

    public function test_falls_through_to_the_rollout_when_nothing_else_matches(): void
    {
        $this->makeFlag('fallthrough', [
            'rollout_percentage' => 100,
            'rules' => [$this->rule('country', 'equals', 'DE', false)],
        ]);

        $evaluation = Flags::evaluate('fallthrough', $this->user);
        $this->assertTrue($evaluation->enabled);
        $this->assertSame(Reason::Rollout, $evaluation->reason);
    }

    public function test_an_unknown_flag_is_off(): void
    {
        $evaluation = Flags::evaluate('does-not-exist', $this->user);

        $this->assertFalse($evaluation->enabled);
        $this->assertSame(Reason::UnknownFlag, $evaluation->reason);
    }

    public function test_the_facade_uses_the_signed_in_user_when_no_subject_is_given(): void
    {
        $this->makeFlag('mine', ['user_targets' => [$this->user->id => true]]);

        $this->assertFalse(Flags::active('mine'));

        $this->actingAs($this->user);

        $this->assertTrue(Flags::active('mine'));
    }
}
