<?php

namespace Tests\Feature;

use App\Facades\Flags;
use App\Flags\Bucketer;
use App\Flags\EvaluationContext;
use App\Flags\FlagDefinition;
use App\Flags\FlagEvaluator;
use App\Flags\Reason;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesFlags;
use Tests\TestCase;

class BucketingTest extends TestCase
{
    use CreatesFlags;
    use RefreshDatabase;

    private function on(string $key, float $percentage, int $userId): bool
    {
        $definition = new FlagDefinition($key, true, false, $percentage);

        return (new FlagEvaluator)->evaluate($definition, new EvaluationContext($userId))->enabled;
    }

    public function test_bucket_is_deterministic_and_in_range(): void
    {
        $bucketer = new Bucketer;

        $expected = hexdec(substr(hash('sha256', 'alpha:user:42'), 0, 8)) % 10000;

        $this->assertSame($expected, $bucketer->bucket('alpha', 'user:42'));
        $this->assertSame($expected, (new Bucketer)->bucket('alpha', 'user:42'));

        foreach (range(1, 500) as $id) {
            $this->assertContains($bucketer->bucket('alpha', "user:$id"), range(0, 9999));
        }
    }

    public function test_same_user_always_gets_the_same_answer(): void
    {
        $answers = array_map(fn () => $this->on('checkout', 37, 1234), range(1, 25));

        $this->assertCount(1, array_unique($answers));
    }

    public function test_users_already_in_a_rollout_stay_in_when_the_percentage_grows(): void
    {
        $steps = [5, 10, 25, 33.5, 50, 75, 99, 100];
        $previous = [];

        foreach ($steps as $percentage) {
            $current = array_filter(range(1, 3000), fn ($id) => $this->on('checkout', $percentage, $id));

            $this->assertSame([], array_diff($previous, $current), "Someone dropped out going to {$percentage}%");
            $this->assertGreaterThanOrEqual(count($previous), count($current));

            $previous = $current;
        }

        $this->assertCount(3000, $previous);
    }

    public function test_rollout_is_close_to_the_requested_percentage(): void
    {
        foreach ([10, 30, 50, 80] as $percentage) {
            $on = count(array_filter(range(1, 20000), fn ($id) => $this->on('distribution', $percentage, $id)));
            $actual = $on / 200;

            $this->assertEqualsWithDelta($percentage, $actual, 1.5, "{$percentage}% rollout landed at {$actual}%");
        }
    }

    public function test_different_flags_bucket_the_same_users_independently(): void
    {
        $ids = range(1, 10000);
        $a = array_filter($ids, fn ($id) => $this->on('flag-a', 50, $id));
        $b = array_filter($ids, fn ($id) => $this->on('flag-b', 50, $id));

        $overlap = count(array_intersect($a, $b)) / count($ids) * 100;

        $this->assertNotEquals($a, $b);
        $this->assertEqualsWithDelta(25, $overlap, 3);
    }

    public function test_zero_percent_is_off_for_everyone_and_hundred_is_on_for_everyone(): void
    {
        foreach (range(1, 300) as $id) {
            $this->assertFalse($this->on('edge', 0, $id));
            $this->assertTrue($this->on('edge', 100, $id));
        }
    }

    public function test_fractional_percentages_use_the_matching_bucket_threshold(): void
    {
        $this->assertSame(1250, (new Bucketer)->threshold(12.5));
        $this->assertSame(1, (new Bucketer)->threshold(0.01));
        $this->assertSame(0, (new Bucketer)->threshold(-5));
        $this->assertSame(10000, (new Bucketer)->threshold(250));
    }

    public function test_tenant_is_the_bucketing_identity_when_there_is_no_user(): void
    {
        $definition = new FlagDefinition('tenant-only', true, false, 50);
        $evaluator = new FlagEvaluator;

        $results = array_map(
            fn ($tenantId) => $evaluator->evaluate($definition, new EvaluationContext(null, $tenantId))->enabled,
            range(1, 400)
        );

        $on = count(array_filter($results));
        $this->assertGreaterThan(140, $on);
        $this->assertLessThan(260, $on);
    }

    public function test_partial_rollout_without_any_identity_is_off(): void
    {
        $evaluation = (new FlagEvaluator)->evaluate(new FlagDefinition('anon', true, false, 50), new EvaluationContext);

        $this->assertFalse($evaluation->enabled);
        $this->assertSame(Reason::NoIdentity, $evaluation->reason);

        $full = (new FlagEvaluator)->evaluate(new FlagDefinition('anon', true, false, 100), new EvaluationContext);
        $this->assertTrue($full->enabled);
    }

    public function test_rollout_through_the_facade_matches_the_percentage_for_real_users(): void
    {
        $tenant = Tenant::factory()->create();
        $users = User::factory()->count(300)->create(['tenant_id' => $tenant->id]);

        $this->makeFlag('facade-rollout', ['rollout_percentage' => 40]);

        $on = $users->filter(fn (User $user) => Flags::active('facade-rollout', $user))->count();

        $this->assertEqualsWithDelta(40, $on / 3, 8);

        $again = $users->filter(fn (User $user) => Flags::active('facade-rollout', $user))->count();
        $this->assertSame($on, $again);
    }
}
