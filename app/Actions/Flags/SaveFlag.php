<?php

namespace App\Actions\Flags;

use App\Flags\FlagManager;
use App\Models\FeatureFlag;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

final class SaveFlag
{
    public function __construct(
        private readonly RecordFlagAudit $audit,
        private readonly FlagManager $flags,
    ) {}

    /**
     * Creates or updates a flag together with its targets and rules, and writes
     * the audit entry in the same transaction. The kill switch is not touched
     * here, it has its own action and its own audit trail.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(?FeatureFlag $flag, array $data, User $actor): FeatureFlag
    {
        $saved = DB::transaction(function () use ($flag, $data, $actor): FeatureFlag {
            $before = $flag ? FlagSnapshot::of($flag) : null;

            $flag ??= new FeatureFlag(['key' => $data['key']]);
            $flag->fill(Arr::only($data, ['name', 'description', 'enabled', 'rollout_percentage']))->save();

            $flag->targets()->delete();
            $flag->rules()->delete();

            foreach (['user' => 'user_targets', 'tenant' => 'tenant_targets'] as $type => $field) {
                foreach ($data[$field] ?? [] as $id => $value) {
                    $flag->targets()->create(['type' => $type, 'target_id' => (int) $id, 'value' => (bool) $value]);
                }
            }

            foreach (array_values($data['rules'] ?? []) as $position => $rule) {
                $flag->rules()->create([
                    'position' => $position,
                    'attribute' => $rule['attribute'],
                    'operator' => $rule['operator'],
                    'value' => (string) $rule['value'],
                    'serve' => (bool) $rule['serve'],
                ]);
            }

            $this->audit->handle(
                $flag->key,
                $before === null ? 'created' : 'updated',
                $actor,
                $before,
                FlagSnapshot::of($flag->refresh()),
            );

            return $flag;
        });

        $this->flags->flush();

        return $saved;
    }
}
