<?php

namespace App\Http\Controllers;

use App\Flags\EvaluationContext;
use App\Flags\FlagDefinition;
use App\Flags\FlagEvaluator;
use App\Http\Requests\PreviewFlagRequest;
use App\Models\FeatureFlag;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class PreviewController extends Controller
{
    /**
     * Evaluates the unsaved form against every customer so the editor can see
     * who would get the flag before saving.
     */
    public function __invoke(PreviewFlagRequest $request, FlagEvaluator $evaluator): JsonResponse
    {
        $data = $request->flagData();
        $key = ($data['key'] ?? '') !== '' ? $data['key'] : 'draft';

        $data['key'] = $key;
        $data['kill_switch'] = (bool) FeatureFlag::where('key', $key)->value('kill_switch');

        $definition = FlagDefinition::fromArray($data);

        $rows = User::query()
            ->with('tenant')
            ->where('role', User::ROLE_MEMBER)
            ->orderBy('name')
            ->get()
            ->map(function (User $user) use ($definition, $evaluator) {
                $result = $evaluator->evaluate($definition, EvaluationContext::from($user));

                return [
                    'name' => $user->name,
                    'tenant' => $user->tenant?->name,
                    'country' => $user->country,
                    'enabled' => $result->enabled,
                    'reason' => $result->reason->label(),
                ];
            });

        $on = $rows->where('enabled', true)->count();

        return response()->json([
            'summary' => [
                'on' => $on,
                'total' => $rows->count(),
                'percent' => $rows->count() > 0 ? round($on / $rows->count() * 100, 1) : 0,
                'kill_switch' => $definition->killSwitch,
            ],
            'rows' => $rows->values(),
        ]);
    }
}
