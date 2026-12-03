<?php

namespace App\Http\Controllers;

use App\Actions\Flags\DeleteFlag;
use App\Actions\Flags\SaveFlag;
use App\Flags\RuleDefinition;
use App\Http\Requests\SaveFlagRequest;
use App\Models\FeatureFlag;
use App\Models\FlagAudit;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FlagController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', FeatureFlag::class);

        $latestIds = FlagAudit::query()->selectRaw('max(id) as id')->groupBy('flag_key')->pluck('id');

        return view('flags.index', [
            'flags' => FeatureFlag::query()->withCount(['targets', 'rules'])->orderBy('key')->get(),
            'latest' => FlagAudit::query()->whereIn('id', $latestIds)->get()->keyBy('flag_key'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', FeatureFlag::class);

        return $this->form(new FeatureFlag(['enabled' => false, 'rollout_percentage' => 0]));
    }

    public function store(SaveFlagRequest $request, SaveFlag $action): RedirectResponse
    {
        $flag = $action->handle(null, $request->flagData(), $request->user());

        return redirect()->route('flags.edit', $flag)->with('status', "Flag {$flag->key} created.");
    }

    public function edit(FeatureFlag $flag): View
    {
        $this->authorize('view', $flag);

        return $this->form($flag->load(['targets', 'rules']));
    }

    public function update(SaveFlagRequest $request, FeatureFlag $flag, SaveFlag $action): RedirectResponse
    {
        $action->handle($flag, $request->flagData(), $request->user());

        return redirect()->route('flags.edit', $flag)->with('status', "Flag {$flag->key} saved.");
    }

    public function destroy(Request $request, FeatureFlag $flag, DeleteFlag $action): RedirectResponse
    {
        $this->authorize('delete', $flag);

        $action->handle($flag, $request->user());

        return redirect()->route('flags.index')->with('status', "Flag {$flag->key} deleted.");
    }

    private function form(FeatureFlag $flag): View
    {
        return view('flags.form', [
            'flag' => $flag,
            'customers' => User::query()->where('role', User::ROLE_MEMBER)->orderBy('name')->get(['id', 'name']),
            'tenants' => Tenant::query()->orderBy('name')->get(['id', 'name']),
            'operators' => RuleDefinition::OPERATORS,
            'audits' => $flag->exists
                ? FlagAudit::where('flag_key', $flag->key)->latest('id')->limit(8)->get()
                : collect(),
            'canEdit' => request()->user()->can($flag->exists ? 'update' : 'create', $flag->exists ? $flag : FeatureFlag::class),
        ]);
    }
}
