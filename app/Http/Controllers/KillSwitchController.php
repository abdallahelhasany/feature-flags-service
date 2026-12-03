<?php

namespace App\Http\Controllers;

use App\Actions\Flags\SetKillSwitch;
use App\Models\FeatureFlag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class KillSwitchController extends Controller
{
    public function update(Request $request, FeatureFlag $flag, SetKillSwitch $action): RedirectResponse
    {
        $this->authorize('toggleKillSwitch', $flag);

        $on = $request->boolean('on');
        $action->handle($flag, $on, $request->user());

        return back()->with('status', $on
            ? "Kill switch on for {$flag->key}. It is off for everyone."
            : "Kill switch off for {$flag->key}.");
    }
}
