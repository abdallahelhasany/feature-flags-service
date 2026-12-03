<?php

namespace App\Http\Controllers;

use App\Models\FeatureFlag;
use App\Models\FlagAudit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', FeatureFlag::class);

        $key = $request->string('flag')->trim()->value();

        return view('audit.index', [
            'audits' => FlagAudit::query()
                ->when($key !== '', fn ($q) => $q->where('flag_key', $key))
                ->latest('id')
                ->paginate(25)
                ->withQueryString(),
            'filter' => $key,
        ]);
    }
}
