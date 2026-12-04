@extends('layouts.admin', ['heading' => 'Dashboard', 'title' => 'VEEPRO Admin'])
@section('content')
<section class="resource-page">
    <div class="toolbar"><div><h2>Overview</h2><p>Monitor users, subscriptions, usage and network health across your VPN service.</p></div><form class="toolbar-actions" method="get" action="{{ route('admin.dashboard') }}"><select class="search" name="range" aria-label="Dashboard date range"><option value="today" @selected($stats['range'] === 'today')>Today</option><option value="7d" @selected($stats['range'] === '7d')>Last 7 days</option><option value="30d" @selected($stats['range'] === '30d')>Last 30 days</option><option value="year" @selected($stats['range'] === 'year')>This year</option><option value="custom" @selected($stats['range'] === 'custom')>Custom range</option></select>@if($stats['range'] === 'custom')<input class="search vp-date-control" type="date" name="from" value="{{ request('from') }}" aria-label="Dashboard start date"><input class="search vp-date-control" type="date" name="to" value="{{ request('to') }}" aria-label="Dashboard end date">@endif<button class="secondary" type="submit">Apply</button><a class="secondary" href="{{ route('admin.dashboard') }}">Refresh</a></form></div>
    <div class="admin-grid">
        @foreach([
            'users' => 'All users', 'registeredUsers' => 'Registered users', 'guestUsers' => 'Guest users',
            'premiumUsers' => 'Premium users', 'activeSubscriptions' => 'Active subscriptions', 'activeSessions' => 'Active sessions',
            'serversTotal' => 'Proxy servers', 'serversAvailable' => 'Available servers', 'openTickets' => 'Open tickets',
        ] as $key => $label)
            <article class="admin-card"><span class="admin-kicker">{{ $label }}</span><strong class="metric">{{ $stats[$key] === null ? '—' : number_format((int) $stats[$key]) }}</strong><small>{{ $stats[$key] === null ? 'Database table unavailable' : 'Live MySQL records' }}</small></article>
        @endforeach
    </div>
    <div class="admin-grid">
        <article class="admin-card"><span class="admin-kicker">Revenue</span><strong class="metric">{{ $stats['revenue'] === null ? '—' : '$'.number_format((float) $stats['revenue'], 2) }}</strong><small>Successful payments recorded in MySQL</small></article>
        <article class="admin-card"><span class="admin-kicker">Download bandwidth</span><strong class="metric">{{ $stats['downloadBytes'] === null ? '—' : number_format((float) $stats['downloadBytes']) }}</strong><small>Bytes recorded in BandwidthUsage</small></article>
        <article class="admin-card"><span class="admin-kicker">Upload bandwidth</span><strong class="metric">{{ $stats['uploadBytes'] === null ? '—' : number_format((float) $stats['uploadBytes']) }}</strong><small>Bytes recorded in BandwidthUsage</small></article>
    </div>
</section>
@endsection
