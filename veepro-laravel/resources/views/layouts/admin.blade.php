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
    <aside class="admin-side">
        <div class="admin-brand"><span class="shield">V</span><div><b>VEEPRO</b><small>Admin Console</small></div></div>
        @php($currentModule = request()->route('module'))
        @php($navGroups = [
            'WORKSPACE' => ['Users', 'Locations', 'Proxy Servers', 'Packages', 'Feature Manager', 'Payments', 'Subscriptions', 'Usage & Analytics', 'Notifications', 'Support Tickets'],
            'CONFIGURATION' => ['Appearance', 'VPN Settings', 'Integrations', 'Email & SMTP', 'Email Templates', 'General Settings', 'Offers & Campaigns', 'Popup Templates', 'Coupon Codes'],
            'SYSTEM' => ['Database & Infrastructure', 'Backups & Restore', 'System Health', 'Admin Users', 'Roles & Permissions', 'Audit Logs', 'Countries', 'Regions', 'Guest Accounts', 'Devices', 'Invoices', 'Refunds', 'Connection Sessions', 'Server Health', 'Usage Records', 'Campaign Events', 'Coupon Redemptions', 'Email Delivery Logs', 'Login Attempts', 'Stripe Webhook Events', 'User Feedback'],
        ])
        <nav class="admin-side-menu" aria-label="Admin navigation">
            <div>
                @php($isDashboard = request()->routeIs('admin.dashboard'))
                <div class="admin-label">HOME</div>
                <a class="admin-nav {{ $isDashboard ? 'active' : '' }}" href="{{ route('admin.dashboard') }}" @if($isDashboard) aria-current="page" @endif>Dashboard</a>
            </div>
            @foreach($navGroups as $label => $items)
                <div>
                    <div class="admin-label">{{ $label }}</div>
                    @foreach($items as $item)
                        @php($moduleSlug = $item === 'Connection Sessions' ? 'proxy-sessions' : \Illuminate\Support\Str::slug($item))
                        @php($isActive = $currentModule === $moduleSlug)
                        <a class="admin-nav {{ $isActive ? 'active' : '' }}" href="{{ route('admin.module', ['module' => $moduleSlug]) }}" @if($isActive) aria-current="page" @endif>{{ $item }}</a>
                    @endforeach
                </div>
            @endforeach
        </nav>
        <form method="post" action="{{ route('admin.logout') }}" class="admin-logout">@csrf<button type="submit">Sign out</button></form>
    </aside>
    <main class="admin-main">
        <header class="admin-header"><div><p class="eyebrow">VEEPRO VPN / Admin</p><h1>{{ $heading ?? 'Dashboard' }}</h1></div><div class="admin-header-actions"><button type="button" class="admin-theme-toggle" data-theme-toggle aria-pressed="false" aria-label="Switch to dark mode">☾ <span>Dark mode</span></button><span class="pill"><span style="width:8px;height:8px;background:#22c55e;border-radius:99px"></span> Authenticated</span></div></header>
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
