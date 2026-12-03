@extends('layouts.app')
@section('title', 'Audit log')
@section('content')
<div class="page-head">
    <div>
        <h1>Audit log</h1>
        <p class="meta">Who changed which flag, and when. Entries survive flag deletion.</p>
    </div>
    <form method="GET" action="{{ route('audit.index') }}" class="inline-form">
        <input name="flag" type="text" value="{{ $filter }}" placeholder="Filter by flag key" aria-label="Flag key">
        <button class="btn secondary" type="submit">Filter</button>
        @if ($filter !== '')<a class="btn quiet" href="{{ route('audit.index') }}">Clear</a>@endif
    </form>
</div>

<div class="card flush">
    @if ($audits->isEmpty())
        <div class="empty"><p>No changes recorded.</p></div>
    @else
    <table class="table">
        <thead><tr><th>When</th><th>Flag</th><th>Action</th><th>Who</th><th>Change</th></tr></thead>
        <tbody>
        @foreach ($audits as $audit)
            <tr>
                <td class="meta nowrap">{{ $audit->created_at->format('Y-m-d H:i') }}</td>
                <td><a href="{{ route('audit.index', ['flag' => $audit->flag_key]) }}"><code>{{ $audit->flag_key }}</code></a></td>
                <td><span class="badge {{ str_contains($audit->action, 'kill_switch_on') || $audit->action === 'deleted' ? 'danger' : 'brand' }}">{{ str_replace('_', ' ', $audit->action) }}</span></td>
                <td>{{ $audit->actor_name }}</td>
                <td>{{ $audit->summary }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @endif
</div>
@if ($audits->hasPages())
<div class="pager">
    @if ($audits->previousPageUrl())<a class="btn secondary small" href="{{ $audits->previousPageUrl() }}">Newer</a>@endif
    <span class="meta">Page {{ $audits->currentPage() }} of {{ $audits->lastPage() }}</span>
    @if ($audits->hasMorePages())<a class="btn secondary small" href="{{ $audits->nextPageUrl() }}">Older</a>@endif
</div>
@endif
@endsection
