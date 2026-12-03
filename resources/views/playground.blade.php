@extends('layouts.app')
@section('title', 'Playground')
@section('content')
<div class="page-head">
    <div>
        <h1>Playground</h1>
        <p class="meta">What the flags look like for the signed-in user, through every helper.</p>
    </div>
</div>

<div class="grid-2">
    <div class="card stack">
        <h2>Your context</h2>
        <dl class="facts">
            <dt>User</dt><dd>{{ $user->name }} <span class="meta">#{{ $user->id }}</span></dd>
            <dt>Tenant</dt><dd>{{ $user->tenant?->name ?? 'None' }}</dd>
            <dt>Plan</dt><dd>{{ $user->tenant?->plan ?? '-' }}</dd>
            <dt>Country</dt><dd>{{ $user->country ?? '-' }}</dd>
        </dl>
    </div>

    <div class="card stack">
        <h2>Blade directive</h2>
        <p class="meta"><code>@@feature('new-checkout') ... @@else ... @@endfeature</code></p>
        @feature('new-checkout')
            <div class="note on">You see the new single-page checkout.</div>
        @else
            <div class="note">You see the classic checkout.</div>
        @endfeature
    </div>

    <div class="card stack">
        <h2>JavaScript helper</h2>
        <p class="meta"><code>data-flag="key"</code> shows an element when the flag is on. <code>Flags.refresh()</code> pulls current values.</p>
        <div class="note on" data-flag="beta-search" hidden>Beta search is on for you.</div>
        <div class="note" data-flag-off="beta-search" hidden>Beta search is off for you.</div>
        <div><button class="btn secondary small" type="button" id="refresh-flags">Refresh flags</button> <span class="meta" id="refresh-status"></span></div>
    </div>

    <div class="card stack">
        <h2>PHP facade</h2>
        <p class="meta"><code>Flags::active('dark-mode')</code> returned <strong>{{ App\Facades\Flags::active('dark-mode') ? 'true' : 'false' }}</strong> for you.</p>
    </div>
</div>

<div class="card flush mt">
    <table class="table">
        <thead><tr><th>Flag</th><th>Result</th><th>Why</th></tr></thead>
        <tbody>
        @forelse ($results as $key => $result)
            <tr>
                <td><code>{{ $key }}</code></td>
                <td><span class="badge {{ $result->enabled ? 'ok' : 'muted' }}">{{ $result->enabled ? 'On' : 'Off' }}</span></td>
                <td class="meta">{{ $result->reason->label() }}</td>
            </tr>
        @empty
            <tr><td colspan="3" class="meta">No flags exist yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('refresh-flags').addEventListener('click', function () {
        var status = document.getElementById('refresh-status');
        status.textContent = 'Refreshing...';
        Flags.refresh().then(function () {
            status.textContent = 'Updated.';
        }).catch(function (error) {
            status.textContent = error.message;
        });
    });
</script>
@endpush
