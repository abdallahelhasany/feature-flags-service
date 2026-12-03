@extends('layouts.app')
@section('title', 'Sign in')
@section('content')
<div class="login">
    <div class="card">
        <h1>Sign in</h1>
        <p class="meta">Manage feature flags, rollouts and who gets what.</p>
        <form method="POST" action="{{ route('login') }}" class="stack">
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username">
                @error('email')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password">
                @error('password')<p class="error">{{ $message }}</p>@enderror
            </div>
            <button class="btn primary" type="submit">Sign in</button>
        </form>
    </div>

    <div class="card">
        <h2>Demo accounts</h2>
        <p class="meta">Every account uses the password <code>password</code>.</p>
        <table class="table compact">
            <thead><tr><th>Account</th><th>Role</th></tr></thead>
            <tbody>
            @foreach ($accounts as $account)
                <tr>
                    <td>{{ $account->name }}<br><span class="meta">{{ $account->email }}</span></td>
                    <td><span class="badge brand">{{ $account->role }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <p class="meta">Admins manage everything, editors change flags and the kill switch, viewers read only. Members only see the playground.</p>
    </div>
</div>
@endsection
