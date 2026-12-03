<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesFlags;
use Tests\TestCase;

class ApiEvaluationTest extends TestCase
{
    use CreatesFlags;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['flags.api_key' => 'test-secret']);
    }

    private function evaluate(array $payload = [], string $key = 'test-secret')
    {
        return $this->withToken($key)->postJson('/api/v1/evaluate', $payload);
    }

    public function test_requests_without_a_key_are_rejected(): void
    {
        $this->postJson('/api/v1/evaluate', [])->assertUnauthorized();
    }

    public function test_a_wrong_key_is_rejected(): void
    {
        $this->evaluate([], 'nope')->assertUnauthorized()->assertJsonPath('message', 'Invalid API key.');
    }

    public function test_the_endpoint_is_closed_when_no_key_is_configured(): void
    {
        config(['flags.api_key' => null]);

        $this->evaluate([], 'anything')->assertStatus(503);
    }

    public function test_evaluates_every_flag_for_a_user(): void
    {
        $tenant = Tenant::factory()->create(['plan' => 'enterprise']);
        $user = User::factory()->create(['tenant_id' => $tenant->id]);

        $this->makeFlag('everyone', ['rollout_percentage' => 100]);
        $this->makeFlag('enterprise', ['rules' => [$this->rule('plan', 'equals', 'enterprise')]]);
        $this->makeFlag('nobody', ['rollout_percentage' => 0]);

        $this->evaluate(['user_id' => $user->id])
            ->assertOk()
            ->assertJsonPath('flags.everyone.enabled', true)
            ->assertJsonPath('flags.everyone.reason', 'rollout')
            ->assertJsonPath('flags.enterprise.enabled', true)
            ->assertJsonPath('flags.enterprise.reason', 'attribute_rule')
            ->assertJsonPath('flags.nobody.enabled', false)
            ->assertJsonPath('flags.nobody.reason', 'default');
    }

    public function test_evaluates_by_tenant_without_a_user(): void
    {
        $tenant = Tenant::factory()->create();
        $this->makeFlag('tenant-flag', ['tenant_targets' => [$tenant->id => true]]);

        $this->evaluate(['tenant_id' => $tenant->id])->assertOk()->assertJsonPath('flags.tenant-flag.enabled', true);
        $this->evaluate([])->assertOk()->assertJsonPath('flags.tenant-flag.enabled', false);
    }

    public function test_can_ask_for_specific_flags_including_unknown_ones(): void
    {
        $this->makeFlag('one', ['rollout_percentage' => 100]);
        $this->makeFlag('two', ['rollout_percentage' => 100]);

        $response = $this->evaluate(['flags' => ['one', 'missing']])->assertOk();

        $response->assertJsonPath('flags.one.enabled', true)
            ->assertJsonPath('flags.missing.enabled', false)
            ->assertJsonPath('flags.missing.reason', 'unknown_flag')
            ->assertJsonMissingPath('flags.two');
    }

    public function test_extra_attributes_can_drive_rules(): void
    {
        $this->makeFlag('new-app', ['rules' => [$this->rule('app_version', 'gte', '3')]]);

        $this->evaluate(['attributes' => ['app_version' => 4]])->assertJsonPath('flags.new-app.enabled', true);
        $this->evaluate(['attributes' => ['app_version' => 2]])->assertJsonPath('flags.new-app.enabled', false);
    }

    public function test_the_kill_switch_is_reported_through_the_api(): void
    {
        $flag = $this->makeFlag('killed', ['rollout_percentage' => 100]);
        $this->actingAs(User::factory()->admin()->create())->put(route('flags.kill-switch', $flag), ['on' => 1]);

        $this->evaluate([])->assertJsonPath('flags.killed.enabled', false)->assertJsonPath('flags.killed.reason', 'kill_switch');
    }

    public function test_validation_errors_are_returned_as_json(): void
    {
        $this->evaluate(['user_id' => 99999])->assertStatus(422)->assertJsonValidationErrors('user_id');
        $this->evaluate(['flags' => 'not-a-list'])->assertStatus(422)->assertJsonValidationErrors('flags');
    }

    public function test_non_scalar_attributes_are_rejected(): void
    {
        $this->evaluate(['attributes' => ['plan' => ['nested' => 'x']]])->assertStatus(422)->assertJsonValidationErrors('attributes.plan');
    }

    public function test_an_empty_flag_set_returns_an_empty_object(): void
    {
        $this->evaluate([])->assertOk()->assertExactJson(['flags' => []]);
    }
}
