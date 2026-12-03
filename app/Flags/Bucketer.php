<?php

namespace App\Flags;

/**
 * Deterministic bucketing. A subject lands in one of 10,000 buckets per flag.
 * The bucket depends only on the flag key and the identity, so it never moves
 * when the rollout percentage changes. Raising the percentage only widens the
 * threshold, which means everyone already in the rollout stays in it.
 */
final class Bucketer
{
    public const BUCKETS = 10000;

    public function bucket(string $flagKey, string $identity): int
    {
        $hash = hash('sha256', $flagKey.':'.$identity);

        return hexdec(substr($hash, 0, 8)) % self::BUCKETS;
    }

    public function threshold(float $percentage): int
    {
        return (int) round(max(0.0, min(100.0, $percentage)) * (self::BUCKETS / 100));
    }

    public function inRollout(string $flagKey, string $identity, float $percentage): bool
    {
        return $this->bucket($flagKey, $identity) < $this->threshold($percentage);
    }
}
