@extends('layouts.app')

@section('title', 'Administrator sign in · '.config('app.name'))

@section('content')
<main class="auth-shell">
    <section class="auth-card auth-card-admin" aria-labelledby="login-title">
        <a class="brand" href="{{ route('login') }}">
            <span class="brand-mark">N</span>
            <span>{{ config('app.name') }}</span>
        </a>
        <div class="auth-intro">
            <p class="eyebrow">ADMINISTRATION</p>
            <h1 id="login-title">Administrator sign in</h1>
            <p>Sign in with your administrator account to manage registered users.</p>
        </div>

        <form action="{{ route('admin.login.store') }}" method="POST" class="stacked-form">
            @csrf
            <div class="field">
                <label for="login">Email or username</label>
                <input id="login" name="login" type="text" value="{{ old('login') }}" autocomplete="username" required autofocus>
                @error('login')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>
            <div class="field">
                <label for="password">Password</label>
                <div class="password-field">
                    <input id="password" name="password" type="password" autocomplete="current-password" required>
                    <button class="password-toggle" type="button" data-password-toggle="password" aria-pressed="false">Show</button>
                </div>
                @error('password')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>
            <button class="button button-primary" type="submit">Sign in to dashboard</button>
        </form>
        <a class="text-link admin-link" href="{{ route('login') }}">Back to user sign in</a>
    </section>
    <p class="page-footnote">Administrator access is restricted to authorized accounts.</p>
</main>
@endsection
