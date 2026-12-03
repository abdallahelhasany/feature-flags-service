<?php

namespace App\Actions\Flags;

use App\Models\FlagAudit;
use App\Models\User;

class RecordFlagAudit
{
    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function handle(string $key, string $action, ?User $actor, ?array $before, ?array $after): ?FlagAudit
    {
        if ($before !== null && $after !== null && $before === $after) {
            return null;
        }

        return FlagAudit::create([
            'flag_key' => $key,
            'action' => $action,
            'actor_id' => $actor?->getKey(),
            'actor_name' => $actor?->name ?? 'system',
            'summary' => $this->summarise($action, $before, $after),
            'before' => $before,
            'after' => $after,
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    private function summarise(string $action, ?array $before, ?array $after): string
    {
        return match ($action) {
            'created' => 'Created flag, '.$this->state($after).', rollout '.$this->percent($after['rollout_percentage']).'.',
            'deleted' => 'Deleted flag.',
            'kill_switch_on' => 'Turned the kill switch on. The flag is off for everyone.',
            'kill_switch_off' => 'Turned the kill switch off.',
            default => $this->changes($before ?? [], $after ?? []),
        };
    }

    /**
     * @param  array<string, mixed>  $after
     */
    private function state(array $after): string
    {
        return $after['enabled'] ? 'enabled' : 'disabled';
    }

    private function percent(float|int $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.').'%';
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    private function changes(array $before, array $after): string
    {
        $parts = [];

        if ($before['enabled'] !== $after['enabled']) {
            $parts[] = $after['enabled'] ? 'enabled the flag' : 'disabled the flag';
        }

        if ($before['rollout_percentage'] !== $after['rollout_percentage']) {
            $parts[] = 'rollout '.$this->percent($before['rollout_percentage']).' to '.$this->percent($after['rollout_percentage']);
        }

        foreach (['user_targets' => 'user overrides', 'tenant_targets' => 'tenant overrides', 'rules' => 'attribute rules'] as $field => $label) {
            if ($before[$field] !== $after[$field]) {
                $parts[] = $label.' changed ('.count($before[$field]).' to '.count($after[$field]).')';
            }
        }

        if ($before['name'] !== $after['name']) {
            $parts[] = 'renamed';
        }

        if ($before['description'] !== $after['description']) {
            $parts[] = 'description edited';
        }

        return ucfirst(implode('; ', $parts)).'.';
    }
}
