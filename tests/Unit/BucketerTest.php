<?php

namespace Tests\Unit;

use App\Flags\Bucketer;
use PHPUnit\Framework\TestCase;

class BucketerTest extends TestCase
{
    public function test_bucket_never_changes_for_the_same_flag_and_identity(): void
    {
        $bucketer = new Bucketer;

        $this->assertSame($bucketer->bucket('checkout', 'user:7'), $bucketer->bucket('checkout', 'user:7'));
    }

    public function test_in_rollout_is_monotonic_in_the_percentage(): void
    {
        $bucketer = new Bucketer;
        
        $firstOn = null;

        foreach (range(0, 100) as $percentage) {
            $on = $bucketer->inRollout('checkout', 'user:7', $percentage);

            if ($on && $firstOn === null) {
                $firstOn = $percentage;
            }

            if ($firstOn !== null) {
                $this->assertTrue($on, "Dropped out at {$percentage}% after joining at {$firstOn}%");
            }
        }

        $this->assertNotNull($firstOn);
    }

    public function test_thresholds_are_clamped(): void
    {
        $bucketer = new Bucketer;

        $this->assertSame(0, $bucketer->threshold(-10));
        $this->assertSame(10000, $bucketer->threshold(1000));
        $this->assertSame(5000, $bucketer->threshold(50));
    }
}
