<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'VEEPRO Admin' }}</title>
    @vite(['resources/css/veepro-admin.css'])
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="admin-sidebar">
        <div class="admin-brand"><span class="shield">V</span><div><strong>VEEPRO</strong><small>Administration</small></div></div>
        <nav class="admin-nav">
            @php($currentModule = request()->route('module'))
            @foreach(['Dashboard', 'Users', 'Locations', 'Countries', 'Regions', 'Proxy Servers', 'Packages', 'Feature Manager', 'Payments', 'Subscriptions', 'Usage & Analytics', 'Notifications', 'Support Tickets', 'Appearance', 'VPN Settings', 'Integrations', 'Email & SMTP', 'Email Templates', 'General Settings', 'Database & Infrastructure', 'Backups & Restore', 'System Health', 'Admin Users', 'Roles & Permissions', 'Audit Logs', 'Offers & Campaigns', 'Popup Templates', 'Coupon Codes', 'User Feedback', 'Guest Accounts', 'Devices', 'Invoices', 'Refunds', 'Connection Sessions', 'Server Health', 'Usage Records', 'Campaign Events', 'Coupon Redemptions', 'Email Delivery Logs', 'Login Attempts', 'Stripe Webhook Events'] as $item)
                @php($moduleSlug = $item === 'Connection Sessions' ? 'proxy-sessions' : \Illuminate\Support\Str::slug($item))
                @php($isActive = $item === 'Dashboard' ? request()->routeIs('admin.dashboard') : $currentModule === $moduleSlug)
                <a href="{{ $item === 'Dashboard' ? route('admin.dashboard') : route('admin.module', ['module' => $moduleSlug]) }}" class="{{ $isActive ? 'active' : '' }}" @if($isActive) aria-current="page" @endif>{{ $item }}</a>
            @endforeach
        </nav>
        <form method="post" action="{{ route('admin.logout') }}" class="admin-logout">@csrf<button type="submit">Sign out</button></form>
    </aside>
    <main class="admin-main">
        <header class="admin-topbar"><div><span class="admin-kicker">VEEPRO VPN</span><h1>{{ $heading ?? 'Dashboard' }}</h1></div><div class="admin-topbar-actions"><button type="button" class="admin-theme-toggle" data-theme-toggle aria-pressed="false" aria-label="Switch to dark mode">☾ <span>Dark mode</span></button><span class="admin-status">Production-compatible Laravel backend</span></div></header>
        @yield('content')
    </main>
</div>
<script>
(() => {
    const shell = document.querySelector('.admin-shell');
    const toggle = document.querySelector('[data-theme-toggle]');
    if (!shell || !toggle) return;
    const storageKey = 'veepro-admin-theme';
    const apply = (dark) => {
        shell.classList.toggle('dark-mode', dark);
        toggle.setAttribute('aria-pressed', dark ? 'true' : 'false');
        toggle.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
        toggle.innerHTML = dark ? '☀ <span>Light mode</span>' : '☾ <span>Dark mode</span>';
    };
    const saved = window.localStorage.getItem(storageKey);
    apply(saved === 'dark' || (saved === null && window.matchMedia('(prefers-color-scheme: dark)').matches));
    toggle.addEventListener('click', () => {
        const dark = !shell.classList.contains('dark-mode');
        window.localStorage.setItem(storageKey, dark ? 'dark' : 'light');
        apply(dark);
    });
})();
</script>
</body>
</html>
