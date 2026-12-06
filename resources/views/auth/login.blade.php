@extends('layouts.app')

@section('title', 'Sign in · '.config('app.name'))

@section('content')
<main class="auth-shell">
    <section class="auth-card" aria-labelledby="login-title">
        <a class="brand" href="{{ route('login') }}" aria-label="{{ config('app.name') }} home">
            <span class="brand-mark">N</span>
            <span>{{ config('app.name') }}</span>
        </a>
        <div class="auth-intro">
            <p class="eyebrow">YOUR NEXT CHAPTER STARTS HERE</p>
            <h1 id="login-title">Welcome back</h1>
            <p>Sign in with your Google account to continue to your workspace.</p>
        </div>

        <button
            class="button button-google"
            id="google-sign-in"
            type="button"
            data-session-url="{{ route('auth.firebase') }}"
        >
            <span class="google-mark" aria-hidden="true">G</span>
            <span>Continue with Google</span>
            <span class="button-spinner" aria-hidden="true"></span>
        </button>
        <p class="form-message" id="google-sign-in-message" role="alert" aria-live="polite"></p>
        <p class="auth-note">Your account details are securely verified before you sign in.</p>
        <a class="text-link admin-link" href="{{ route('admin.login') }}">Administrator sign in</a>
    </section>
    <p class="page-footnote">A simple, secure space to learn and grow.</p>
</main>
@endsection
