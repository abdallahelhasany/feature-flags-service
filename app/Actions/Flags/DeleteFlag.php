<?php

namespace App\Actions\Flags;

use App\Flags\FlagManager;
use App\Models\FeatureFlag;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeleteFlag
{
    public function __construct(
        private readonly RecordFlagAudit $audit,
        private readonly FlagManager $flags,
    ) {}

    public function handle(FeatureFlag $flag, User $actor): void
    {
        DB::transaction(function () use ($flag, $actor): void {
            $before = FlagSnapshot::of($flag);

            $flag->delete();

            $this->audit->handle($flag->key, 'deleted', $actor, $before, null);
        });

        $this->flags->flush();
    }
}
