@extends('layouts.admin', ['heading' => 'Dashboard', 'title' => 'VEEPRO Admin'])
@section('content')
<section class="resource-page">
    <div class="toolbar"><div><h2>System overview</h2><p>Live counts from the existing VEEPRO MySQL tables.</p></div><a class="secondary" href="{{ route('admin.dashboard') }}">Refresh</a></div>
    <div class="admin-grid">
        @foreach(['User' => 'Users', 'Subscription' => 'Subscriptions', 'Payment' => 'Payments', 'ProxyServer' => 'Proxy servers', 'SupportTicket' => 'Support tickets'] as $key => $label)
            <article class="admin-card"><span class="admin-kicker">{{ $label }}</span><strong class="metric">{{ $counts[$key] === null ? '—' : number_format($counts[$key]) }}</strong><small>{{ $counts[$key] === null ? 'Database table unavailable' : 'Records in MySQL' }}</small></article>
        @endforeach
    </div>
    <div class="admin-card"><h3>Migration status</h3><p>This Blade shell is connected to the legacy PascalCase schema. API compatibility and module migrations continue in the same recoverable Laravel directory.</p></div>
</section>
@endsection
