@extends('layouts.app')
@section('title', 'Flags')
@section('content')
<div class="page-head">
    <div>
        <h1>Feature flags</h1>
        <p class="meta">{{ $flags->count() }} {{ Str::plural('flag', $flags->count()) }}. The kill switch beats every other setting.</p>
    </div>
    @can('create', App\Models\FeatureFlag::class)
        <a class="btn primary" href="{{ route('flags.create') }}">New flag</a>
    @endcan
</div>

<div class="card flush">
    @if ($flags->isEmpty())
        <div class="empty">
            <p>No flags yet.</p>
            @can('create', App\Models\FeatureFlag::class)
                <a class="btn secondary" href="{{ route('flags.create') }}">Create the first flag</a>
            @endcan
        </div>
    @else
    <table class="table">
        <thead>
        <tr>
            <th>Flag</th><th>State</th><th>Rollout</th><th>Targeting</th><th>Last change</th><th></th>
        </tr>
        </thead>
        <tbody>
        @foreach ($flags as $flag)
            @php($last = $latest[$flag->key] ?? null)
            <tr>
                <td>
                    <a class="strong" href="{{ route('flags.edit', $flag) }}">{{ $flag->name }}</a><br>
                    <code>{{ $flag->key }}</code>
                </td>
                <td>
                    @if ($flag->kill_switch)
                        <span class="badge danger">Killed</span>
                    @elseif ($flag->enabled)
                        <span class="badge ok">Enabled</span>
                    @else
                        <span class="badge muted">Disabled</span>
                    @endif
                </td>
                <td class="num">
                    <div class="bar" title="{{ rtrim(rtrim(number_format($flag->rollout_percentage, 2), '0'), '.') }}%"><span style="width: {{ $flag->rollout_percentage }}%"></span></div>
                    {{ rtrim(rtrim(number_format($flag->rollout_percentage, 2), '0'), '.') }}%
                </td>
                <td class="meta">{{ $flag->targets_count }} {{ Str::plural('override', $flag->targets_count) }}, {{ $flag->rules_count }} {{ Str::plural('rule', $flag->rules_count) }}</td>
                <td class="meta">
                    @if ($last)
                        {{ $last->actor_name }}<br>{{ $last->created_at->diffForHumans() }}
                    @else
                        -
                    @endif
                </td>
                <td class="actions">
                    @can('toggleKillSwitch', $flag)
                        <form method="POST" action="{{ route('flags.kill-switch', $flag) }}">
                            @csrf @method('PUT')
                            <input type="hidden" name="on" value="{{ $flag->kill_switch ? 0 : 1 }}">
                            <button class="btn {{ $flag->kill_switch ? 'secondary' : 'quiet' }} small" type="submit">{{ $flag->kill_switch ? 'Restore' : 'Kill' }}</button>
                        </form>
                    @endcan
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @endif
</div>
@endsection
