@extends('layouts.app')

@section('title', 'User dashboard · '.config('app.name'))

@section('content')
<main class="page-shell dashboard-shell">
    <header class="topbar">
        <a class="brand" href="{{ route('admin.dashboard') }}">
            <span class="brand-mark">N</span>
            <span>{{ config('app.name') }} <span class="brand-subtitle">ADMIN</span></span>
        </a>
        <div class="topbar-actions">
            <span class="admin-greeting">Signed in as {{ $admin->name }}</span>
            <form action="{{ route('admin.logout') }}" method="POST">
                @csrf
                <button class="button button-outline" type="submit">Sign out</button>
            </form>
        </div>
    </header>

    <section class="dashboard-heading">
        <div>
            <p class="eyebrow">ADMINISTRATION</p>
            <h1>Registered users</h1>
            <p>Review accounts that have signed in with Google.</p>
        </div>
        <div class="summary-card">
            <span class="summary-icon" aria-hidden="true">↗</span>
            <div>
                <span class="summary-label">Total users</span>
                <strong>{{ number_format($totalUsers) }}</strong>
            </div>
        </div>
    </section>

    <section class="table-card" aria-labelledby="user-list-heading">
        <div class="table-heading">
            <div>
                <h2 id="user-list-heading">User directory</h2>
                <p>{{ $users->total() }} {{ \Illuminate\Support\Str::plural('account', $users->total()) }}</p>
            </div>
            <form action="{{ route('admin.dashboard') }}" method="GET" class="search-form" role="search">
                <label class="visually-hidden" for="user-search">Search by name or email</label>
                <input id="user-search" type="search" name="q" value="{{ $search }}" placeholder="Search name or email">
                <button class="button button-primary button-small" type="submit">Search</button>
                @if ($search !== '')
                    <a class="text-link clear-search" href="{{ route('admin.dashboard') }}">Clear</a>
                @endif
            </form>
        </div>

        @if ($users->isEmpty())
            <div class="empty-state">
                <span class="empty-icon" aria-hidden="true">◎</span>
                <h3>{{ $search !== '' ? 'No matching users' : 'No users yet' }}</h3>
                <p>{{ $search !== '' ? 'Try another name or email address.' : 'Registered Google accounts will appear here.' }}</p>
            </div>
        @else
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">User</th>
                            <th scope="col">Email</th>
                            <th scope="col">Provider</th>
                            <th scope="col">Registered</th>
                            <th scope="col">Last login</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr>
                                <td class="row-number">{{ $users->firstItem() + $loop->index }}</td>
                                <td>
                                    <div class="table-user">
                                        <span class="table-avatar">
                                            @if ($user->photo_url)
                                                <img src="{{ $user->photo_url }}" alt="">
                                            @else
                                                {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                                            @endif
                                        </span>
                                        <span class="table-user-name">{{ $user->name }}</span>
                                    </div>
                                </td>
                                <td class="email-cell">{{ $user->email }}</td>
                                <td><span class="provider-badge">{{ $user->auth_provider === 'google.com' ? 'Google' : $user->auth_provider }}</span></td>
                                <td>{{ $user->created_at->format('M j, Y') }}</td>
                                <td>{{ $user->last_login_at?->format('M j, Y · g:i A') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($users->hasPages())
                <nav class="pagination" aria-label="Pagination">
                    <span>Page {{ $users->currentPage() }} of {{ $users->lastPage() }}</span>
                    <div class="pagination-actions">
                        @if ($users->previousPageUrl())
                            <a class="button button-outline button-small" href="{{ $users->previousPageUrl() }}">Previous</a>
                        @else
                            <span class="button button-outline button-small button-disabled" aria-disabled="true">Previous</span>
                        @endif
                        @if ($users->nextPageUrl())
                            <a class="button button-outline button-small" href="{{ $users->nextPageUrl() }}">Next</a>
                        @else
                            <span class="button button-outline button-small button-disabled" aria-disabled="true">Next</span>
                        @endif
                    </div>
                </nav>
            @endif
        @endif
    </section>
</main>
@endsection
