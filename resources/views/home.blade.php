@extends('layouts.app')

@section('title', 'Home · '.config('app.name'))

@section('content')
<main class="page-shell">
    <header class="topbar">
        <a class="brand" href="{{ route('home') }}">
            <span class="brand-mark">N</span>
            <span>{{ config('app.name') }}</span>
        </a>
        <form action="{{ route('logout') }}" method="POST" data-logout-form>
            @csrf
            <button class="button button-outline" type="submit">Sign out</button>
        </form>
    </header>

    <section class="welcome-panel">
        <p class="eyebrow">YOUR PERSONAL SPACE</p>
        <h1>Welcome, {{ $user->name }}</h1>
        <p>You’re signed in and ready to continue.</p>
    </section>

    <section class="profile-card" aria-labelledby="profile-heading">
        <div class="profile-avatar">
            @if ($user->photo_url)
                <img src="{{ $user->photo_url }}" alt="{{ $user->name }} profile photo">
            @else
                <span aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            @endif
        </div>
        <div class="profile-details">
            <p class="eyebrow">ACCOUNT DETAILS</p>
            <h2 id="profile-heading">{{ $user->name }}</h2>
            <dl class="detail-list">
                <div>
                    <dt>Email address</dt>
                    <dd>{{ $user->email }}</dd>
                </div>
                <div>
                    <dt>Signed in with</dt>
                    <dd>{{ $user->auth_provider === 'google.com' ? 'Google' : $user->auth_provider }}</dd>
                </div>
                <div>
                    <dt>Last login</dt>
                    <dd>{{ $user->last_login_at?->format('M j, Y · g:i A') ?? 'Just now' }}</dd>
                </div>
            </dl>
        </div>
    </section>
    <p class="quiet-note">Your profile information is managed securely by your Google account.</p>
</main>
@endsection
