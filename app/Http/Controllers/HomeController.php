<?php

namespace App\Http\Controllers;

use App\Flags\Evaluation;
use App\Flags\FlagManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        return redirect()->route($request->user()->isStaff() ? 'flags.index' : 'playground');
    }

    public function playground(Request $request, FlagManager $flags): View
    {
        $user = $request->user()->load('tenant');

        return view('playground', [
            'user' => $user,
            'results' => $flags->all($user),
        ]);
    }

    /**
     * Fresh flag values for the signed-in user, read by the JavaScript helper.
     */
    public function mine(FlagManager $flags): JsonResponse
    {
        return response()->json(
            collect($flags->all())->map(fn (Evaluation $e) => $e->enabled)->all() ?: (object) []
        );
    }
}
