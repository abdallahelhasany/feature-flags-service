<?php

namespace App\Flags;

use App\Models\FeatureFlag;

/**
 * Immutable snapshot of a flag's configuration. The evaluator only ever sees
 * this, so evaluation works the same for saved flags, cached flags and drafts
 * that exist only in the dashboard preview.
 */
final readonly class FlagDefinition
{
    /**
     * @param  array<int, bool>  $userTargets    user id => served value
     * @param  array<int, bool>  $tenantTargets  tenant id => served value
     * @param  list<RuleDefinition>  $rules
     */
    public function __construct(
        public string $key,
        public bool $enabled,
        public bool $killSwitch,
        public float $rolloutPercentage,
        public array $userTargets = [],
        public array $tenantTargets = [],
        public array $rules = [],
    ) {}

    public static function fromModel(FeatureFlag $flag): self
    {
        $flag->loadMissing(['targets', 'rules']);

        $users = [];
        $tenants = [];

        foreach ($flag->targets as $target) {
            if ($target->type === 'user') {
                $users[$target->target_id] = $target->value;
            } else {
                $tenants[$target->target_id] = $target->value;
            }
        }

        return new self(
            $flag->key,
            $flag->enabled,
            $flag->kill_switch,
            (float) $flag->rollout_percentage,
            $users,
            $tenants,
            $flag->rules
                ->sortBy('position')
                ->map(fn ($rule) => new RuleDefinition($rule->attribute, $rule->operator, $rule->value, $rule->serve))
                ->values()
                ->all(),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['key'],
            (bool) $data['enabled'],
            (bool) $data['kill_switch'],
            (float) $data['rollout_percentage'],
            collect($data['user_targets'] ?? [])->mapWithKeys(fn ($v, $k) => [(int) $k => (bool) $v])->all(),
            collect($data['tenant_targets'] ?? [])->mapWithKeys(fn ($v, $k) => [(int) $k => (bool) $v])->all(),
            collect($data['rules'] ?? [])
                ->map(fn ($r) => new RuleDefinition($r['attribute'], $r['operator'], (string) $r['value'], (bool) $r['serve']))
                ->values()
                ->all(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'enabled' => $this->enabled,
            'kill_switch' => $this->killSwitch,
            'rollout_percentage' => $this->rolloutPercentage,
            'user_targets' => $this->userTargets,
            'tenant_targets' => $this->tenantTargets,
            'rules' => array_map(fn (RuleDefinition $r) => $r->toArray(), $this->rules),
        ];
    }
}
