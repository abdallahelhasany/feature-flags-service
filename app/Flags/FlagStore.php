<?php

namespace App\Flags;

use App\Models\FeatureFlag;
use Illuminate\Contracts\Cache\Repository;

/**
 * Cached read side. All flag definitions live under one cache entry, so a read
 * is a single cache hit and a change invalidates everything in one forget().
 */
final class FlagStore
{
    public const CACHE_KEY = 'feature-flags.definitions';

    public function __construct(private readonly Repository $cache) {}

    /**
     * @return array<string, FlagDefinition>
     */
    public function all(): array
    {
        $rows = $this->cache->rememberForever(self::CACHE_KEY, function (): array {
            return FeatureFlag::query()
                ->with(['targets', 'rules'])
                ->orderBy('key')
                ->get()
                ->mapWithKeys(fn (FeatureFlag $flag) => [$flag->key => FlagDefinition::fromModel($flag)->toArray()])
                ->all();
        });

        return array_map(fn (array $row) => FlagDefinition::fromArray($row), $rows);
    }

    public function find(string $key): ?FlagDefinition
    {
        return $this->all()[$key] ?? null;
    }

    public function flush(): void
    {
        $this->cache->forget(self::CACHE_KEY);
    }
}
