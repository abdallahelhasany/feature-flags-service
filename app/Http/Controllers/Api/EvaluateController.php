<?php

namespace App\Http\Controllers\Api;

use App\Flags\Evaluation;
use App\Flags\FlagManager;
use App\Http\Controllers\Controller;
use App\Http\Requests\EvaluateFlagsRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class EvaluateController extends Controller
{
    public function __invoke(EvaluateFlagsRequest $request, FlagManager $flags): JsonResponse
    {
        $subject = $request->filled('user_id')
            ? User::with('tenant')->findOrFail($request->integer('user_id'))
            : ['tenant_id' => $request->input('tenant_id')];

        $results = $flags->all($subject, $request->input('attributes', []), $request->input('flags'));

        return response()->json([
            'flags' => collect($results)->map(fn (Evaluation $e) => [
                'enabled' => $e->enabled,
                'reason' => $e->reason->value,
            ]),
        ]);
    }
}
