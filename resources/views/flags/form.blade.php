@extends('layouts.app')
@section('title', $flag->exists ? $flag->name : 'New flag')

@php
    $userRows = old('user_targets', $flag->targets->where('type', 'user')->map(fn ($t) => ['id' => $t->target_id, 'value' => $t->value ? 1 : 0])->values()->all());
    $tenantRows = old('tenant_targets', $flag->targets->where('type', 'tenant')->map(fn ($t) => ['id' => $t->target_id, 'value' => $t->value ? 1 : 0])->values()->all());
    $ruleRows = old('rules', $flag->rules->map(fn ($r) => ['attribute' => $r->attribute, 'operator' => $r->operator, 'value' => $r->value, 'serve' => $r->serve ? 1 : 0])->values()->all());
    $percent = old('rollout_percentage', rtrim(rtrim(number_format($flag->rollout_percentage ?? 0, 2, '.', ''), '0'), '.') ?: 0);
@endphp

@section('content')
<div class="page-head">
    <div>
        <a class="meta" href="{{ route('flags.index') }}">All flags</a>
        <h1>{{ $flag->exists ? $flag->name : 'New flag' }}</h1>
        @if ($flag->exists)<code>{{ $flag->key }}</code>@endif
    </div>
    @if ($flag->exists)
        <div class="head-actions">
            @can('toggleKillSwitch', $flag)
                <form method="POST" action="{{ route('flags.kill-switch', $flag) }}">
                    @csrf @method('PUT')
                    <input type="hidden" name="on" value="{{ $flag->kill_switch ? 0 : 1 }}">
                    <button class="btn {{ $flag->kill_switch ? 'secondary' : 'danger-outline' }}" type="submit">{{ $flag->kill_switch ? 'Turn kill switch off' : 'Kill switch on' }}</button>
                </form>
            @endcan
            @can('delete', $flag)
                <form method="POST" action="{{ route('flags.destroy', $flag) }}" onsubmit="return confirm('Delete this flag? Its audit history stays.');">
                    @csrf @method('DELETE')
                    <button class="btn quiet" type="submit">Delete</button>
                </form>
            @endcan
        </div>
    @endif
</div>

@if ($flag->kill_switch)
    <div class="flash danger" role="alert">The kill switch is on. This flag is off for everyone, whatever the settings below say.</div>
@endif

<div class="split">
<form id="flag-form" method="POST" class="stack-lg"
      action="{{ $flag->exists ? route('flags.update', $flag) : route('flags.store') }}"
      data-preview-url="{{ route('flags.preview') }}">
    @csrf
    @if ($flag->exists) @method('PUT') @endif

    <fieldset class="plain" @disabled(! $canEdit)>
        <div class="card stack">
            <h2>Details</h2>
            <div class="field">
                <label for="key">Key</label>
                @if ($flag->exists)
                    <input id="key" name="key" type="text" value="{{ $flag->key }}" readonly>
                    <p class="hint">The key is fixed once created. Code and the API refer to it.</p>
                @else
                    <input id="key" name="key" type="text" value="{{ old('key') }}" placeholder="new-checkout" required pattern="[a-z0-9][a-z0-9._\-]{1,62}">
                    <p class="hint">Lowercase letters, digits, dot, dash and underscore.</p>
                @endif
                @error('key')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="name">Name</label>
                <input id="name" name="name" type="text" value="{{ old('name', $flag->name) }}" required maxlength="120">
                @error('name')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="2" maxlength="1000">{{ old('description', $flag->description) }}</textarea>
                @error('description')<p class="error">{{ $message }}</p>@enderror
            </div>
            <label class="check">
                <input type="hidden" name="enabled" value="0">
                <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $flag->enabled))>
                <span>Enabled. A disabled flag is off for everyone.</span>
            </label>
        </div>

        <div class="card stack">
            <h2>Percentage rollout</h2>
            <p class="meta">Applies after overrides and rules. Each user lands in a fixed bucket per flag, so raising the percentage only adds people.</p>
            <div class="rollout">
                <input id="rollout-range" type="range" min="0" max="100" step="1" value="{{ (int) round((float) $percent) }}" aria-label="Rollout percentage slider">
                <div class="field inline">
                    <input name="rollout_percentage" type="number" min="0" max="100" step="0.01" value="{{ $percent }}" required aria-label="Rollout percentage">
                    <span class="meta">%</span>
                </div>
            </div>
            @error('rollout_percentage')<p class="error">{{ $message }}</p>@enderror
        </div>

        <div class="card stack">
            <h2>User overrides</h2>
            <p class="meta">Force a single user on or off. Wins over tenant overrides, rules and rollout.</p>
            <div id="rows-user_targets" class="rows">
                @foreach ($userRows as $i => $row)
                    <div class="row-item">
                        <select name="user_targets[{{ $i }}][id]" aria-label="User">
                            @foreach ($customers as $c)<option value="{{ $c->id }}" @selected((int) ($row['id'] ?? 0) === $c->id)>{{ $c->name }} (#{{ $c->id }})</option>@endforeach
                        </select>
                        <select name="user_targets[{{ $i }}][value]" aria-label="Serve">
                            <option value="1" @selected((int) ($row['value'] ?? 1) === 1)>On</option>
                            <option value="0" @selected((int) ($row['value'] ?? 1) === 0)>Off</option>
                        </select>
                        <button class="btn quiet small" type="button" data-remove-row>Remove</button>
                    </div>
                @endforeach
            </div>
            <div><button class="btn secondary small" type="button" data-add-row="user_targets">Add user override</button></div>
            @error('user_targets.*')<p class="error">{{ $message }}</p>@enderror
        </div>

        <div class="card stack">
            <h2>Tenant overrides</h2>
            <p class="meta">Force a whole company on or off.</p>
            <div id="rows-tenant_targets" class="rows">
                @foreach ($tenantRows as $i => $row)
                    <div class="row-item">
                        <select name="tenant_targets[{{ $i }}][id]" aria-label="Tenant">
                            @foreach ($tenants as $t)<option value="{{ $t->id }}" @selected((int) ($row['id'] ?? 0) === $t->id)>{{ $t->name }}</option>@endforeach
                        </select>
                        <select name="tenant_targets[{{ $i }}][value]" aria-label="Serve">
                            <option value="1" @selected((int) ($row['value'] ?? 1) === 1)>On</option>
                            <option value="0" @selected((int) ($row['value'] ?? 1) === 0)>Off</option>
                        </select>
                        <button class="btn quiet small" type="button" data-remove-row>Remove</button>
                    </div>
                @endforeach
            </div>
            <div><button class="btn secondary small" type="button" data-add-row="tenant_targets">Add tenant override</button></div>
            @error('tenant_targets.*')<p class="error">{{ $message }}</p>@enderror
        </div>

        <div class="card stack">
            <h2>Attribute rules</h2>
            <p class="meta">Checked in order, the first match decides. Known attributes: <code>plan</code>, <code>country</code>, <code>role</code>, <code>email_domain</code>. Lists use commas.</p>
            <div id="rows-rules" class="rows">
                @foreach ($ruleRows as $i => $row)
                    <div class="row-item">
                        <input name="rules[{{ $i }}][attribute]" type="text" value="{{ $row['attribute'] ?? '' }}" placeholder="attribute" aria-label="Attribute" required>
                        <select name="rules[{{ $i }}][operator]" aria-label="Operator">
                            @foreach ($operators as $op)<option value="{{ $op }}" @selected(($row['operator'] ?? 'equals') === $op)>{{ str_replace('_', ' ', $op) }}</option>@endforeach
                        </select>
                        <input name="rules[{{ $i }}][value]" type="text" value="{{ $row['value'] ?? '' }}" placeholder="value" aria-label="Value" required>
                        <select name="rules[{{ $i }}][serve]" aria-label="Serve">
                            <option value="1" @selected((int) ($row['serve'] ?? 1) === 1)>Serve on</option>
                            <option value="0" @selected((int) ($row['serve'] ?? 1) === 0)>Serve off</option>
                        </select>
                        <button class="btn quiet small" type="button" data-remove-row>Remove</button>
                    </div>
                @endforeach
            </div>
            <div><button class="btn secondary small" type="button" data-add-row="rules">Add rule</button></div>
            @error('rules.*')<p class="error">{{ $message }}</p>@enderror
        </div>
    </fieldset>

    @if ($canEdit)
        <div><button class="btn primary" type="submit">{{ $flag->exists ? 'Save changes' : 'Create flag' }}</button></div>
    @else
        <p class="meta">You have read-only access.</p>
    @endif
</form>

<aside class="stack-lg">
    <div class="card stack">
        <h2>Live preview</h2>
        <p class="meta">Who gets this flag with the settings in the form, saved or not.</p>
        <p id="preview-summary" class="big" aria-live="polite">Calculating...</p>
        <p id="preview-note" class="meta" hidden>The saved kill switch is on, so nobody gets this flag.</p>
        <div class="scroll">
            <table class="table compact preview-table">
                <thead><tr><th>Customer</th><th>Tenant</th><th>Country</th><th>Result</th><th>Why</th></tr></thead>
                <tbody id="preview-body"></tbody>
            </table>
        </div>
    </div>

    @if ($flag->exists)
    <div class="card stack">
        <h2>Recent changes</h2>
        @forelse ($audits as $audit)
            <div class="audit-line">
                <span class="strong">{{ $audit->actor_name }}</span>
                <span class="meta">{{ $audit->created_at->format('M j, H:i') }}</span>
                <div>{{ $audit->summary }}</div>
            </div>
        @empty
            <p class="meta">No changes recorded.</p>
        @endforelse
        <a class="meta" href="{{ route('audit.index', ['flag' => $flag->key]) }}">Full history</a>
    </div>
    @endif
</aside>
</div>

<template id="tpl-user_targets">
    <div class="row-item">
        <select name="user_targets[__i__][id]" aria-label="User">
            @foreach ($customers as $c)<option value="{{ $c->id }}">{{ $c->name }} (#{{ $c->id }})</option>@endforeach
        </select>
        <select name="user_targets[__i__][value]" aria-label="Serve"><option value="1">On</option><option value="0">Off</option></select>
        <button class="btn quiet small" type="button" data-remove-row>Remove</button>
    </div>
</template>
<template id="tpl-tenant_targets">
    <div class="row-item">
        <select name="tenant_targets[__i__][id]" aria-label="Tenant">
            @foreach ($tenants as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
        </select>
        <select name="tenant_targets[__i__][value]" aria-label="Serve"><option value="1">On</option><option value="0">Off</option></select>
        <button class="btn quiet small" type="button" data-remove-row>Remove</button>
    </div>
</template>
<template id="tpl-rules">
    <div class="row-item">
        <input name="rules[__i__][attribute]" type="text" placeholder="attribute" aria-label="Attribute" required>
        <select name="rules[__i__][operator]" aria-label="Operator">
            @foreach ($operators as $op)<option value="{{ $op }}">{{ str_replace('_', ' ', $op) }}</option>@endforeach
        </select>
        <input name="rules[__i__][value]" type="text" placeholder="value" aria-label="Value" required>
        <select name="rules[__i__][serve]" aria-label="Serve"><option value="1">Serve on</option><option value="0">Serve off</option></select>
        <button class="btn quiet small" type="button" data-remove-row>Remove</button>
    </div>
</template>
@endsection

@push('scripts')
    <script src="{{ asset('js/flag-form.js') }}"></script>
@endpush
