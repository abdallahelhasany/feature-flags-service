<?php

namespace App\Actions\Flags;

use App\Flags\FlagManager;
use App\Models\FeatureFlag;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class SetKillSwitch
{
    public function __construct(
        private readonly RecordFlagAudit $audit,
        private readonly FlagManager $flags,
    ) {}

    public function handle(FeatureFlag $flag, bool $on, User $actor): FeatureFlag
    {
        DB::transaction(function () use ($flag, $on, $actor): void {
            $before = FlagSnapshot::of($flag);

            $flag->kill_switch = $on;
            $flag->save();

            $this->audit->handle(
                $flag->key,
                $on ? 'kill_switch_on' : 'kill_switch_off',
                $actor,
                $before,
                FlagSnapshot::of($flag),
            );
        });

        $this->flags->flush();

        return $flag;
    }
}
