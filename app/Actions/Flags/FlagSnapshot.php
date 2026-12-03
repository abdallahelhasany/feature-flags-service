<?php

namespace App\Actions\Flags;

use App\Models\FeatureFlag;

final class FlagSnapshot
{
    /**
     * Plain-array view of a flag used for audit before/after records.
     *
     * @return array<string, mixed>
     */
    public static function of(FeatureFlag $flag): array
    {
        $flag->load(['targets', 'rules']);

        return [
            'name' => $flag->name,
            'description' => $flag->description,
            'enabled' => $flag->enabled,
            'kill_switch' => $flag->kill_switch,
            'rollout_percentage' => (float) $flag->rollout_percentage,
            'user_targets' => $flag->targets->where('type', 'user')->sortBy('target_id')
                ->mapWithKeys(fn ($t) => [(string) $t->target_id => $t->value])->all(),
            'tenant_targets' => $flag->targets->where('type', 'tenant')->sortBy('target_id')
                ->mapWithKeys(fn ($t) => [(string) $t->target_id => $t->value])->all(),
            'rules' => $flag->rules->sortBy('position')->map(fn ($r) => [
                'attribute' => $r->attribute,
                'operator' => $r->operator,
                'value' => $r->value,
                'serve' => $r->serve,
            ])->values()->all(),
        ];
    }
}
