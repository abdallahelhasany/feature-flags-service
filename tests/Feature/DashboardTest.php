<?php

namespace Tests\Feature;

use App\Actions\Flags\RecordFlagAudit;
use App\Models\FeatureFlag;
use App\Models\FlagAudit;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesFlags;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use CreatesFlags;
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'key' => 'new-checkout',
            'name' => 'New checkout',
            'description' => 'Single page checkout',
            'enabled' => 1,
            'rollout_percentage' => 25,
        ], $overrides);
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get(route('flags.index'))->assertRedirect(route('login'));
        $this->post(route('flags.store'), $this->payload())->assertRedirect(route('login'));
    }

    public function test_login_works_and_staff_land_on_the_flag_list(): void
    {
        $user = User::factory()->admin()->create(['email' => 'boss@flags.test']);

        $this->post('/login', ['email' => 'boss@flags.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);

        $this->get('/')->assertRedirect(route('flags.index'));
    }

    public function test_members_go_to_the_playground_and_cannot_open_the_dashboard(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)->get('/')->assertRedirect(route('playground'));
        $this->get(route('playground'))->assertOk();
        $this->get(route('flags.index'))->assertForbidden();
        $this->get(route('audit.index'))->assertForbidden();
        $this->post(route('flags.preview'), $this->payload())->assertForbidden();
    }

    public function test_an_editor_creates_a_flag_with_targets_and_rules_and_it_is_audited(): void
    {
        $editor = User::factory()->editor()->create(['name' => 'Karim Saad']);
        $tenant = Tenant::factory()->create();
        $customer = User::factory()->create(['tenant_id' => $tenant->id]);

        $this->actingAs($editor)->post(route('flags.store'), $this->payload([
            'user_targets' => [['id' => $customer->id, 'value' => 0]],
            'tenant_targets' => [['id' => $tenant->id, 'value' => 1]],
            'rules' => [['attribute' => 'country', 'operator' => 'in', 'value' => 'EG,SA', 'serve' => 1]],
        ]))->assertRedirect(route('flags.edit', 'new-checkout'));

        $flag = FeatureFlag::where('key', 'new-checkout')->with(['targets', 'rules'])->firstOrFail();

        $this->assertSame(25.0, $flag->rollout_percentage);
        $this->assertFalse($flag->kill_switch);
        $this->assertCount(2, $flag->targets);
        $this->assertFalse($flag->targets->firstWhere('type', 'user')->value);
        $this->assertTrue($flag->targets->firstWhere('type', 'tenant')->value);
        $this->assertSame('EG,SA', $flag->rules->first()->value);

        $audit = FlagAudit::where('flag_key', 'new-checkout')->sole();
        $this->assertSame('created', $audit->action);
        $this->assertSame($editor->id, $audit->actor_id);
        $this->assertSame('Karim Saad', $audit->actor_name);
        $this->assertEquals(25.0, $audit->after['rollout_percentage']);
        $this->assertNull($audit->before);
    }

    public function test_updating_a_flag_replaces_targets_and_records_before_and_after(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Nadia']);
        $customer = User::factory()->create();
        $flag = $this->makeFlag('checkout', [
            'rollout_percentage' => 10,
            'user_targets' => [$customer->id => true],
            'rules' => [$this->rule('plan', 'equals', 'pro')],
        ]);

        $this->actingAs($admin)->put(route('flags.update', $flag), [
            'name' => 'Checkout',
            'enabled' => 1,
            'rollout_percentage' => 60,
            'user_targets' => [],
            'rules' => [],
        ])->assertRedirect(route('flags.edit', $flag));

        $flag->refresh()->load(['targets', 'rules']);
        $this->assertSame(60.0, $flag->rollout_percentage);
        $this->assertCount(0, $flag->targets);
        $this->assertCount(0, $flag->rules);

        $audit = FlagAudit::where('flag_key', 'checkout')->where('action', 'updated')->sole();
        $this->assertSame('Nadia', $audit->actor_name);
        $this->assertEquals(10.0, $audit->before['rollout_percentage']);
        $this->assertEquals(60.0, $audit->after['rollout_percentage']);
        $this->assertStringContainsString('Rollout 10% to 60%', $audit->summary);
        $this->assertStringContainsString('user overrides changed (1 to 0)', $audit->summary);
    }

    public function test_saving_without_changes_writes_no_audit_entry(): void
    {
        $admin = User::factory()->admin()->create();
        $flag = $this->makeFlag('quiet', ['name' => 'Quiet', 'rollout_percentage' => 5]);
        $before = FlagAudit::count();

        $this->actingAs($admin)->put(route('flags.update', $flag), [
            'name' => 'Quiet', 'enabled' => 1, 'rollout_percentage' => 5,
        ])->assertRedirect();

        $this->assertSame($before, FlagAudit::count());
    }

    public function test_the_edit_form_cannot_change_the_kill_switch_or_the_key(): void
    {
        $admin = User::factory()->admin()->create();
        $flag = $this->makeFlag('locked');

        $this->actingAs($admin)->put(route('flags.update', $flag), [
            'name' => 'Locked', 'enabled' => 1, 'rollout_percentage' => 10, 'kill_switch' => 1,
        ])->assertRedirect();

        $this->assertFalse($flag->refresh()->kill_switch);

        $this->put(route('flags.update', $flag), [
            'key' => 'other', 'name' => 'Locked', 'enabled' => 1, 'rollout_percentage' => 10,
        ])->assertSessionHasErrors('key');
        $this->assertDatabaseMissing('feature_flags', ['key' => 'other']);
    }

    public function test_validation_rejects_bad_input(): void
    {
        $this->makeFlag('taken');
        $editor = User::factory()->editor()->create();

        $this->actingAs($editor);

        $this->post(route('flags.store'), $this->payload(['key' => 'Bad Key!']))->assertSessionHasErrors('key');
        $this->post(route('flags.store'), $this->payload(['key' => 'taken']))->assertSessionHasErrors('key');
        $this->post(route('flags.store'), $this->payload(['rollout_percentage' => 101]))->assertSessionHasErrors('rollout_percentage');
        $this->post(route('flags.store'), $this->payload(['rollout_percentage' => -1]))->assertSessionHasErrors('rollout_percentage');
        $this->post(route('flags.store'), $this->payload(['name' => '']))->assertSessionHasErrors('name');
        $this->post(route('flags.store'), $this->payload(['user_targets' => [['id' => 999999, 'value' => 1]]]))->assertSessionHasErrors('user_targets.0.id');
        $this->post(route('flags.store'), $this->payload([
            'rules' => [['attribute' => 'plan', 'operator' => 'matches', 'value' => 'x', 'serve' => 1]],
        ]))->assertSessionHasErrors('rules.0.operator');
        $this->post(route('flags.store'), $this->payload([
            'rules' => [['attribute' => 'Bad Attr', 'operator' => 'equals', 'value' => 'x', 'serve' => 1]],
        ]))->assertSessionHasErrors('rules.0.attribute');

        $this->assertSame(1, FeatureFlag::count());
    }

    public function test_a_repeated_target_keeps_only_its_last_value(): void
    {
        $editor = User::factory()->editor()->create();
        $customer = User::factory()->create();

        $this->actingAs($editor)->post(route('flags.store'), $this->payload([
            'user_targets' => [['id' => $customer->id, 'value' => 1], ['id' => $customer->id, 'value' => 0]],
        ]))->assertRedirect();

        $flag = FeatureFlag::where('key', 'new-checkout')->with('targets')->firstOrFail();
        $this->assertCount(1, $flag->targets);
        $this->assertFalse($flag->targets->first()->value);
    }

    public function test_viewers_can_look_but_not_change_anything(): void
    {
        $viewer = User::factory()->viewer()->create();
        $flag = $this->makeFlag('watch');

        $this->actingAs($viewer);

        $this->get(route('flags.index'))->assertOk()->assertSee('watch');
        $this->get(route('flags.edit', $flag))->assertOk()->assertSee('read-only access');
        $this->get(route('flags.create'))->assertForbidden();
        $this->post(route('flags.store'), $this->payload())->assertForbidden();
        $this->put(route('flags.update', $flag), $this->payload(['key' => null]))->assertForbidden();
        $this->put(route('flags.kill-switch', $flag), ['on' => 1])->assertForbidden();
        $this->delete(route('flags.destroy', $flag))->assertForbidden();

        $this->assertFalse($flag->refresh()->kill_switch);
    }

    public function test_only_admins_can_delete_and_the_audit_trail_outlives_the_flag(): void
    {
        $editor = User::factory()->editor()->create();
        $admin = User::factory()->admin()->create(['name' => 'Nadia']);
        $flag = $this->makeFlag('retire-me');

        $this->actingAs($editor)->delete(route('flags.destroy', $flag))->assertForbidden();
        $this->assertDatabaseHas('feature_flags', ['key' => 'retire-me']);

        $this->actingAs($admin)->delete(route('flags.destroy', $flag))->assertRedirect(route('flags.index'));

        $this->assertDatabaseMissing('feature_flags', ['key' => 'retire-me']);
        $this->assertDatabaseCount('flag_targets', 0);
        $this->assertSame(['created', 'deleted'], FlagAudit::where('flag_key', 'retire-me')->orderBy('id')->pluck('action')->all());
        $this->assertSame('Nadia', FlagAudit::where('action', 'deleted')->value('actor_name'));
    }

    public function test_kill_switch_toggle_is_audited_with_the_actor(): void
    {
        $editor = User::factory()->editor()->create(['name' => 'Karim']);
        $flag = $this->makeFlag('risky', ['rollout_percentage' => 100]);

        $this->actingAs($editor)->put(route('flags.kill-switch', $flag), ['on' => 1])
            ->assertRedirect()->assertSessionHas('status');
        $this->assertTrue($flag->refresh()->kill_switch);

        $this->put(route('flags.kill-switch', $flag), ['on' => 0])->assertRedirect();
        $this->assertFalse($flag->refresh()->kill_switch);

        $audits = FlagAudit::where('flag_key', 'risky')->whereIn('action', ['kill_switch_on', 'kill_switch_off'])->orderBy('id')->get();
        $this->assertSame(['kill_switch_on', 'kill_switch_off'], $audits->pluck('action')->all());
        $this->assertSame(['Karim', 'Karim'], $audits->pluck('actor_name')->all());
        $this->assertTrue($audits[0]->after['kill_switch']);
        $this->assertFalse($audits[0]->before['kill_switch']);
    }

    public function test_a_failure_while_auditing_rolls_the_whole_change_back(): void
    {
        $this->mock(RecordFlagAudit::class)->shouldReceive('handle')->andThrow(new \RuntimeException('audit store down'));
        $editor = User::factory()->editor()->create();

        $this->actingAs($editor)->withoutExceptionHandling();

        try {
            $this->post(route('flags.store'), $this->payload());
            $this->fail('Expected the audit failure to surface.');
        } catch (\RuntimeException $e) {
            $this->assertSame('audit store down', $e->getMessage());
        }

        $this->assertSame(0, FeatureFlag::count());
        $this->assertSame(0, \App\Models\FlagTarget::count());
    }

    public function test_the_audit_page_lists_changes_and_filters_by_flag(): void
    {
        $viewer = User::factory()->viewer()->create();
        $this->makeFlag('alpha', [], User::factory()->admin()->create(['name' => 'Nadia']));
        $this->makeFlag('zulu-flag');

        $this->actingAs($viewer)->get(route('audit.index'))->assertOk()->assertSee('alpha')->assertSee('zulu-flag')->assertSee('Nadia');
        $this->get(route('audit.index', ['flag' => 'alpha']))->assertOk()->assertSee('<code>alpha</code>', false)->assertDontSee('<code>zulu-flag</code>', false);
    }

    public function test_preview_shows_who_would_get_the_flag_for_unsaved_settings(): void
    {
        $viewer = User::factory()->viewer()->create();
        $acme = Tenant::factory()->create(['plan' => 'enterprise']);
        $small = Tenant::factory()->create(['plan' => 'free']);
        User::factory()->count(3)->create(['tenant_id' => $acme->id]);
        User::factory()->count(7)->create(['tenant_id' => $small->id]);

        $response = $this->actingAs($viewer)->postJson(route('flags.preview'), [
            'key' => 'draft-flag',
            'name' => 'Draft',
            'enabled' => 1,
            'rollout_percentage' => 0,
            'rules' => [['attribute' => 'plan', 'operator' => 'equals', 'value' => 'enterprise', 'serve' => 1]],
        ])->assertOk();

        $response->assertJsonPath('summary.on', 3)
            ->assertJsonPath('summary.total', 10)
            ->assertJsonPath('summary.percent', 30)
            ->assertJsonCount(10, 'rows');

        $this->assertSame(3, collect($response->json('rows'))->where('reason', 'Attribute rule')->count());
        $this->assertDatabaseMissing('feature_flags', ['key' => 'draft-flag']);
    }

    public function test_preview_respects_the_saved_kill_switch_and_validates_input(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->count(5)->create();
        $flag = $this->makeFlag('killed', ['rollout_percentage' => 100]);
        $this->actingAs($admin)->put(route('flags.kill-switch', $flag), ['on' => 1]);

        $this->postJson(route('flags.preview'), [
            'key' => 'killed', 'name' => 'Killed', 'enabled' => 1, 'rollout_percentage' => 100,
        ])->assertOk()->assertJsonPath('summary.on', 0)->assertJsonPath('summary.kill_switch', true);

        $this->postJson(route('flags.preview'), [
            'key' => 'x', 'name' => 'X', 'enabled' => 1, 'rollout_percentage' => 500,
        ])->assertStatus(422)->assertJsonValidationErrors('rollout_percentage');
    }

    public function test_preview_percentage_matches_the_real_rollout(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->count(200)->create(['tenant_id' => Tenant::factory()->create()->id]);

        $this->makeFlag('real', ['rollout_percentage' => 35]);

        $preview = $this->actingAs($admin)->postJson(route('flags.preview'), [
            'key' => 'real', 'name' => 'Real', 'enabled' => 1, 'rollout_percentage' => 35,
        ])->json('summary.on');

        $actual = User::where('role', 'member')->with('tenant')->get()
            ->filter(fn (User $u) => \App\Facades\Flags::active('real', $u))->count();

        $this->assertSame($actual, $preview);
    }
}
