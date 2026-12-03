<?php

namespace Tests\Feature;

use App\Facades\Flags;
use App\Flags\FlagStore;
use App\Models\FeatureFlag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesFlags;
use Tests\TestCase;

class CacheInvalidationTest extends TestCase
{
    use CreatesFlags;
    use RefreshDatabase;

    private function queriesDuring(callable $callback): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $callback();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    public function test_evaluations_are_served_from_cache_after_the_first_read(): void
    {
        $user = User::factory()->create();
        $this->makeFlag('cached', ['rollout_percentage' => 100]);
        Flags::flush();

        $first = $this->queriesDuring(fn () => Flags::active('cached', ['user_id' => $user->id]));
        $second = $this->queriesDuring(fn () => Flags::active('cached', ['user_id' => $user->id]));

        $this->assertGreaterThan(0, $first);
        $this->assertSame(0, $second);
        $this->assertTrue(Cache::has(FlagStore::CACHE_KEY));
    }

    public function test_saving_a_flag_invalidates_the_cache(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $flag = $this->makeFlag('toggle', ['rollout_percentage' => 100]);

        $this->assertTrue(Flags::active('toggle', $user));
        $this->assertTrue(Cache::has(FlagStore::CACHE_KEY));

        $this->actingAs($admin)->put(route('flags.update', $flag), [
            'name' => 'Toggle',
            'enabled' => 1,
            'rollout_percentage' => 0,
        ])->assertRedirect();

        $this->assertFalse(Cache::has(FlagStore::CACHE_KEY));
        $this->assertFalse(Flags::active('toggle', $user));
    }

    public function test_the_kill_switch_takes_effect_on_the_next_evaluation(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $flag = $this->makeFlag('toggle', ['rollout_percentage' => 100]);

        $this->assertTrue(Flags::active('toggle', $user));

        $this->actingAs($admin)->put(route('flags.kill-switch', $flag), ['on' => 1])->assertRedirect();
        $this->assertFalse(Flags::active('toggle', $user));

        $this->put(route('flags.kill-switch', $flag), ['on' => 0])->assertRedirect();
        $this->assertTrue(Flags::active('toggle', $user));
    }

    public function test_deleting_a_flag_invalidates_the_cache(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $flag = $this->makeFlag('gone', ['rollout_percentage' => 100]);

        $this->assertTrue(Flags::active('gone', $user));

        $this->actingAs($admin)->delete(route('flags.destroy', $flag))->assertRedirect();

        $this->assertFalse(Flags::active('gone', $user));
        $this->assertSame(0, FeatureFlag::count());
    }

    public function test_a_new_flag_is_visible_immediately_after_creation(): void
    {
        $user = User::factory()->create();

        $this->assertFalse(Flags::active('fresh', $user));

        $this->makeFlag('fresh', ['rollout_percentage' => 100]);

        $this->assertTrue(Flags::active('fresh', $user));
    }

    public function test_cached_definitions_survive_a_round_trip_unchanged(): void
    {
        $tenant = \App\Models\Tenant::factory()->create();
        $user = User::factory()->create(['tenant_id' => $tenant->id]);

        $this->makeFlag('round-trip', [
            'rollout_percentage' => 0,
            'user_targets' => [$user->id => true],
            'tenant_targets' => [$tenant->id => false],
            'rules' => [$this->rule('country', 'in', 'EG,SA', true)],
        ]);

        $fromDb = $this->app->make(FlagStore::class)->find('round-trip');
        Flags::flush();
        $fromCache = $this->app->make(FlagStore::class)->find('round-trip');
        $cachedAgain = $this->app->make(FlagStore::class)->find('round-trip');

        $this->assertEquals($fromDb, $fromCache);
        $this->assertEquals($fromCache, $cachedAgain);
        $this->assertSame([$user->id => true], $cachedAgain->userTargets);
    }
}
