<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $runtimeAppearance = null;
        try { $runtimeAppearance = \Illuminate\Support\Facades\DB::table('AppearanceSetting')->where('published', true)->orderByDesc('updatedAt')->first(); } catch (\Throwable) { }
        $runtimeTokens = $runtimeAppearance ? (json_decode((string) $runtimeAppearance->tokens, true) ?: []) : [];
        $runtimeRadius = ['small' => '8px', 'medium' => '12px', 'large' => '16px', 'rounded' => '24px'][$runtimeTokens['radius'] ?? 'medium'] ?? '12px';
    @endphp
    <title>{{ $title ?? 'VEEPRO Admin' }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @vite(['resources/css/veepro-shell.css', 'resources/css/veepro-admin.css', 'resources/css/veepro-users.css', 'resources/js/app.js'])
</head>
<body class="admin-body" data-configured-theme="{{ $runtimeTokens['theme'] ?? 'system' }}" style="--vp-user-blue:{{ $runtimeTokens['primary'] ?? '#2563EB' }};--vp-user-page:{{ $runtimeTokens['background'] ?? '#F6F8FB' }};--vp-user-sidebar:{{ $runtimeTokens['sidebar'] ?? '#0F172A' }};--vp-user-ink:{{ $runtimeTokens['text'] ?? '#0F172A' }};--vp-user-radius:{{ $runtimeRadius }}">
<div class="admin-shell">
    <aside class="vp-sidebar" aria-label="Primary navigation">
        <div class="vp-brand"><span class="vp-brand-mark">V</span><div><b>VEEPRO <em>VPN</em></b><small>Admin Console</small></div></div>
        <div class="vp-sidebar-tools"><label class="vp-sidebar-search"><x-admin.icon name="search" size="16" /><input type="search" data-sidebar-search placeholder="Search menus…" aria-label="Search menus"><button type="button" data-sidebar-search-clear aria-label="Clear menu search">×</button></label><div class="vp-sidebar-actions"><button type="button" data-sidebar-expand>Expand all</button><button type="button" data-sidebar-collapse>Collapse all</button></div></div>
        @php($currentModule = request()->route('module'))
        @php($navGroups = [
            'WORKSPACE' => ['Users', 'Locations', 'Proxy Servers', 'Packages', 'Feature Manager', 'Payments', 'Subscriptions', 'Analytics', 'Notifications', 'Support Tickets'],
            'CONFIGURATION' => ['Appearance', 'VPN Settings', 'Integrations', 'Email & SMTP', 'Email Templates', 'General Settings', 'Offers & Campaigns', 'Popup Templates', 'Coupon Codes'],
            'SYSTEM' => ['Database & Infrastructure', 'Backups & Restore', 'System Health', 'Admin Users', 'Roles & Permissions', 'Audit Logs', 'Countries', 'Regions', 'Guest Accounts', 'Devices', 'Invoices', 'Refunds', 'Connection Sessions', 'Server Health', 'Usage Records', 'Campaign Events', 'Coupon Redemptions', 'Email Delivery Logs', 'Login Attempts', 'Stripe Webhook Events', 'User Feedback'],
        ])
        <nav class="vp-sidebar-nav" aria-label="Admin navigation" tabindex="0">
            <div class="vp-nav-group" data-sidebar-group="overview">
                @php($isDashboard = request()->routeIs('admin.dashboard'))
                <button class="vp-nav-label vp-nav-group-toggle" type="button" data-sidebar-group-toggle aria-expanded="true"><span>OVERVIEW</span><span class="vp-nav-chevron">⌄</span></button>
                <div class="vp-nav-group-items"><div class="vp-nav-group-items-inner"><a class="vp-nav-link {{ $isDashboard ? 'active' : '' }}" data-nav-label="Overview Dashboard" href="{{ route('admin.dashboard') }}" @if($isDashboard) aria-current="page" @endif><x-admin.icon name="home" /><span>Overview</span></a></div></div>
            </div>
            @foreach($navGroups as $label => $items)
                @php($groupKey = strtolower(str_replace(' ', '-', $label)))
                <div class="vp-nav-group" data-sidebar-group="{{ $groupKey }}">
                    <button class="vp-nav-label vp-nav-group-toggle" type="button" data-sidebar-group-toggle aria-expanded="true"><span>{{ $label }}</span><span class="vp-nav-chevron">⌄</span></button>
                    <div class="vp-nav-group-items"><div class="vp-nav-group-items-inner">
                    @foreach($items as $item)
                        @php($moduleSlug = $item === 'Connection Sessions' ? 'proxy-sessions' : ($item === 'Analytics' ? 'usage-analytics' : \Illuminate\Support\Str::slug($item)))
                        @php($navIcon = match($item) { 'Users', 'Guest Accounts', 'Devices' => 'users', 'Locations', 'Countries', 'Regions' => 'globe', 'Proxy Servers', 'Server Health', 'Connection Sessions' => 'server', 'Packages', 'Feature Manager' => 'layers', 'Payments', 'Invoices', 'Refunds', 'Coupon Codes', 'Coupon Redemptions' => 'billing', 'Subscriptions' => 'calendar', 'Analytics', 'Usage Records', 'Bandwidth Usage' => 'chart', 'Notifications' => 'bell', 'Support Tickets' => 'headset', 'Appearance', 'VPN Settings', 'Integrations', 'Email & SMTP', 'Email Templates', 'General Settings' => 'settings', default => 'logs' })
                        @php($isActive = $currentModule === $moduleSlug)
                        <a class="vp-nav-link {{ $isActive ? 'active' : '' }}" data-nav-label="{{ $item }} {{ $moduleSlug }}" href="{{ route('admin.module', ['module' => $moduleSlug]) }}" @if($isActive) aria-current="page" @endif><x-admin.icon name="{{ $navIcon }}" /><span>{{ $item }}</span></a>
                    @endforeach
                    </div></div>
                </div>
            @endforeach
            <div class="vp-sidebar-no-results" data-sidebar-no-results hidden>No matching menu items.</div>
        </nav>
    </aside>
    <main class="vp-main">
        <header class="vp-header"><button class="vp-menu-toggle" type="button" data-menu-toggle aria-label="Open navigation"><x-admin.icon name="menu" size="20" /></button><div class="vp-global-search" role="search"><x-admin.icon name="search" /><input type="search" data-global-search placeholder="Search anything…" aria-label="Global search"><kbd>⌘ K</kbd></div><div class="vp-header-actions"><details class="vp-header-menu"><summary class="vp-header-icon" aria-label="Notifications"><x-admin.icon name="bell" /><i></i></summary><div class="vp-popover"><strong>Notifications</strong><span>No new notifications.</span></div></details><button type="button" class="vp-theme-toggle" data-theme-toggle aria-pressed="false" aria-label="Switch theme"><x-admin.icon name="sun" size="17" /></button><div class="vp-profile-menu"><button type="button" class="vp-profile" data-profile-trigger aria-haspopup="menu" aria-expanded="false"><span class="vp-avatar">{{ strtoupper(substr((string) auth()->user()?->name, 0, 2) ?: 'VA') }}</span><span><strong>{{ auth()->user()?->name ?? 'VEEPRO Admin' }}</strong><small>Administrator</small></span><span class="vp-profile-chevron" aria-hidden="true">⌄</span></button><div class="vp-popover vp-profile-popover" data-profile-popover role="menu" hidden><strong>{{ auth()->user()?->email ?? 'Administrator' }}</strong><a role="menuitem" class="{{ request()->routeIs('admin.account-settings') ? 'is-current' : '' }}" href="{{ route('admin.account-settings') }}"><x-admin.icon name="user" size="16" />Account settings</a><a role="menuitem" class="{{ request()->routeIs('admin.module') && request()->route('module') === 'appearance' ? 'is-current' : '' }}" href="{{ route('admin.module', 'appearance') }}"><x-admin.icon name="sun" size="16" />Appearance</a><form method="post" action="{{ route('admin.logout') }}">@csrf<button type="submit" role="menuitem"><x-admin.icon name="logout" size="16" />Sign out</button></form></div></div></div></header>
        @yield('content')
    </main>
</div>
<div class="vp-toast-stack" aria-live="polite">
    @if(session('status') || $errors->any())
    <div class="vp-toast {{ $errors->any() ? 'vp-toast-error' : 'vp-toast-success' }}" role="{{ $errors->any() ? 'alert' : 'status' }}" data-toast>
        <span class="vp-toast-mark" aria-hidden="true">{{ $errors->any() ? '!' : '✓' }}</span>
        <div class="vp-toast-copy"><strong>{{ $errors->any() ? 'Action could not be completed' : 'Changes saved' }}</strong><p>{{ $errors->any() ? $errors->first() : session('status') }}</p></div>
        <button type="button" data-toast-close aria-label="Dismiss notification">×</button><i aria-hidden="true"></i>
    </div>
    @endif
</div>
<script>
(() => {
    if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
    const shell = document.querySelector('.vp-shell, .admin-shell');
    const toggle = document.querySelector('[data-theme-toggle]');
    if (!shell || !toggle) return;
    const storageKey = 'veepro-admin-theme';
    const apply = (dark) => {
        shell.classList.toggle('dark-mode', dark);
        toggle.setAttribute('aria-pressed', dark ? 'true' : 'false');
        toggle.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
        toggle.setAttribute('data-theme', dark ? 'dark' : 'light');
    };
    const saved = window.localStorage.getItem(storageKey);
    const configured = document.body.dataset.configuredTheme || 'system';
    apply(saved ? saved === 'dark' : configured === 'dark' || (configured === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches));
    toggle.addEventListener('click', () => {
        const dark = !shell.classList.contains('dark-mode');
        window.localStorage.setItem(storageKey, dark ? 'dark' : 'light');
        apply(dark);
    });
    const menuToggle = document.querySelector('[data-menu-toggle]');
    menuToggle?.addEventListener('click', () => {
        if (window.matchMedia('(max-width: 640px)').matches) shell.classList.toggle('sidebar-open');
        else { const collapsed = !shell.classList.contains('sidebar-collapsed'); shell.classList.toggle('sidebar-collapsed', collapsed); window.localStorage.setItem('veepro-admin-sidebar-collapsed', collapsed ? '1' : '0'); }
    });
    const sidebarNav = document.querySelector('.vp-sidebar-nav');
    const sidebarScrollKey = 'veepro-admin-sidebar-scroll';
    if (sidebarNav) {
        const savedScroll = Number.parseInt(window.sessionStorage.getItem(sidebarScrollKey) || '0', 10);
        if (Number.isFinite(savedScroll)) sidebarNav.scrollTop = savedScroll;
        sidebarNav.querySelectorAll('a.vp-nav-link').forEach((link) => link.addEventListener('click', () => {
            window.sessionStorage.setItem(sidebarScrollKey, String(sidebarNav.scrollTop));
        }));
        sidebarNav.addEventListener('scroll', () => window.sessionStorage.setItem(sidebarScrollKey, String(sidebarNav.scrollTop)), { passive: true });
    }
    window.scrollTo({ top: 0, left: 0, behavior: 'auto' });
    document.addEventListener('click', (event) => {
        if (shell.classList.contains('sidebar-open') && !event.target.closest('.vp-sidebar') && !event.target.closest('[data-menu-toggle]')) shell.classList.remove('sidebar-open');
    });
})();
</script>
</body>
</html>
