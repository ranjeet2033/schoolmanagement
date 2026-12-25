@php
    $appSettings = \Illuminate\Support\Facades\DB::table('platform_settings')->whereIn('key', ['appearance_preset', 'custom_primary', 'custom_sidebar'])->pluck('value', 'key');
    $themeCatalog = [
        'default' => ['Indigo Pro',   '#4f46e5', '#0f172a'],
        'ocean'   => ['Ocean Blue',   '#0284c7', '#0c192c'],
        'teal'    => ['Teal Classic', '#0d9488', '#102428'],
        'emerald' => ['Emerald',      '#059669', '#0e241b'],
        'sunset'  => ['Amber Gold',   '#d97706', '#1e1b18'],
        'rose'    => ['Rose Berry',   '#e11d48', '#24121c'],
    ];
    $presetMap = ['Default' => ['#4f46e5', '#0f172a'], 'Ocean' => ['#0284c7', '#0c192c'], 'Royal' => ['#4f46e5', '#1e1b4b']];
    $sessionTheme = session('erp_theme') ?: request()->cookie('erp_theme');
    $sessionMode = session('erp_mode') ?: request()->cookie('erp_mode', 'light');
    if ($sessionTheme && isset($themeCatalog[$sessionTheme])) {
        [$themeLabel, $themeAccent, $themeSide] = $themeCatalog[$sessionTheme];
    } else {
        $preset = $appSettings['appearance_preset'] ?? 'Default';
        [$themeAccent, $themeSide] = $preset === 'Custom'
            ? [$appSettings['custom_primary'] ?? '#4f46e5', $appSettings['custom_sidebar'] ?? '#0f172a']
            : ($presetMap[$preset] ?? ['#4f46e5', '#0f172a']);
    }
    if ($sessionMode === 'dark') {
        $themeSide = '#0b1220';
    }
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="ltr" data-mode="{{ $sessionMode }}" data-theme="{{ $sessionTheme ?? 'default' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Dashboard') · JUST eCAMPUS</title>
<link rel="icon" type="image/png" href="{{ asset('erp/favicon.png') }}?v={{ filemtime(public_path('erp/favicon.png')) }}">
<link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v={{ filemtime(public_path('favicon.ico')) }}">
<link rel="apple-touch-icon" href="{{ asset('erp/favicon.png') }}?v={{ filemtime(public_path('erp/favicon.png')) }}">
<link rel="stylesheet" href="{{ asset('erp/app.css') }}?v={{ filemtime(public_path('erp/app.css')) }}">
<script src="{{ asset('erp/app.js') }}?v={{ filemtime(public_path('erp/app.js')) }}" defer></script>
<style>:root{--accent:{{ $themeAccent }};--accent-dark:color-mix(in srgb, {{ $themeAccent }} 85%, #000);--side:{{ $themeSide }};}</style>
</head>
<body>
@guest
    @yield('content')
@else
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="{{ route('dashboard') }}" title="JUST eCAMPUS Home">
            <span class="brand-logo-thumb">
                <img src="{{ asset('erp/just-ecampus-logo.jpg') }}" alt="JUST eCAMPUS">
            </span>
            <span class="brand-text">
                <strong>JUST eCAMPUS</strong>
                <small>Smart Campus. Smarter Management.</small>
            </span>
        </a>
        <label class="menu-search"><x-erp-icon name="search"/><input type="search" placeholder="{{ __('Search Menu...') }}" aria-label="{{ __('Search Menu...') }}" data-menu-search></label>
        <nav aria-label="Main navigation">
            @php
                $u = auth()->user();
                $isPlatformMode = $u->isSuperAdmin() && !session('impersonating_school_id');
                $hasPlatformPerms = $u->hasPermission('platform.schools') || $u->hasPermission('platform.plans') || $u->hasPermission('platform.billing') || $u->hasPermission('platform.settings');
            @endphp
            <div class="nav-group"><p>{{ __($hasPlatformPerms && !session('impersonating_school_id') ? 'Platform' : 'Workspace') }}</p>
                <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><x-erp-icon name="grid" class="amber"/> {{ __('Dashboard') }}</a>
                <a class="nav-link {{ request()->routeIs('platform.profile') ? 'active' : '' }}" href="{{ route('platform.profile') }}"><x-erp-icon name="user" class="rose"/> {{ __('My Profile') }}</a>
                @if($u->hasPermission('platform.schools'))<a class="nav-link {{ request()->routeIs('platform.schools*') ? 'active' : '' }}" href="{{ route('platform.schools') }}"><x-erp-icon name="school" class="violet"/> {{ __('Schools') }}</a>@endif
                @if($u->hasPermission('platform.plans'))<a class="nav-link {{ request()->routeIs('platform.plans*') ? 'active' : '' }}" href="{{ route('platform.plans') }}"><x-erp-icon name="package" class="cyan"/> {{ __('Plans') }}</a>@endif
                @if($u->hasPermission('platform.addons'))<a class="nav-link {{ request()->routeIs('platform.addons*') ? 'active' : '' }}" href="{{ route('platform.addons') }}"><x-erp-icon name="puzzle" class="amber"/> {{ __('Plan Add-ons') }}</a>@endif
                @if($u->hasPermission('platform.team'))<a class="nav-link {{ request()->routeIs('platform.team*') ? 'active' : '' }}" href="{{ route('platform.team') }}"><x-erp-icon name="users" class="rose"/> {{ __('Team') }}</a>@endif
                @if($u->hasPermission('platform.billing'))<a class="nav-link {{ request()->routeIs('platform.billing*') ? 'active' : '' }}" href="{{ route('platform.billing') }}"><x-erp-icon name="wallet" class="green"/> {{ __('Billing') }}</a>@endif
                @if($u->hasPermission('platform.templates'))<a class="nav-link {{ request()->routeIs('platform.templates*') ? 'active' : '' }}" href="{{ route('platform.templates') }}"><x-erp-icon name="file" class="violet"/> {{ __('Templates') }}</a>@endif
                @if($u->hasPermission('reports.view'))
                <details class="nav-collapse" @if(request()->routeIs('reports*') || request()->routeIs('platform.reports*')) open @endif>
                    <summary><span style="display:flex;align-items:center;gap:10px"><x-erp-icon name="chart" class="cyan" style="width:18px;height:18px"/> {{ __('Reports') }}</span><span style="font-size:11px">▾</span></summary>
                    <div class="nav-collapse-list">
                        @if($u->hasPermission('reports.login-logs'))<a class="nav-sublink {{ request()->routeIs('platform.reports.login-logs') ? 'active' : '' }}" href="{{ route('platform.reports.login-logs') }}">» Login Logs</a>@endif
                        @if($u->hasPermission('reports.schools-usage'))<a class="nav-sublink {{ request()->routeIs('platform.reports.schools-usage') ? 'active' : '' }}" href="{{ route('platform.reports.schools-usage') }}">» Schools Usage</a>@endif
                        @if($u->hasPermission('reports.fee-collections'))<a class="nav-sublink {{ request()->routeIs('platform.reports.fee-collections') ? 'active' : '' }}" href="{{ route('platform.reports.fee-collections') }}">» Fee Collections</a>@endif
                        @if($u->hasPermission('reports.income-expense'))<a class="nav-sublink {{ request()->routeIs('platform.reports.income-expense') ? 'active' : '' }}" href="{{ route('platform.reports.income-expense') }}">» Income &amp; Expense</a>@endif
                        @if($u->hasPermission('reports.attendance-trends'))<a class="nav-sublink {{ request()->routeIs('platform.reports.attendance-trends') ? 'active' : '' }}" href="{{ route('platform.reports.attendance-trends') }}">» Attendance Trends</a>@endif
                        @if($u->hasPermission('reports.engagement-audit'))<a class="nav-sublink {{ request()->routeIs('platform.reports.engagement-audit') ? 'active' : '' }}" href="{{ route('platform.reports.engagement-audit') }}">» Engagement Audit</a>@endif
                        @if($u->hasPermission('reports.communications'))<a class="nav-sublink {{ request()->routeIs('platform.reports.communications') ? 'active' : '' }}" href="{{ route('platform.reports.communications') }}">» Communications</a>@endif
                        <a class="nav-sublink {{ request()->routeIs('reports') ? 'active' : '' }}" href="{{ route('reports') }}">» Overview</a>
                    </div>
                </details>
                @endif
                @if($u->hasPermission('platform.settings'))
                <details class="nav-collapse" @if(request()->routeIs('platform.settings*')) open @endif>
                    <summary><span style="display:flex;align-items:center;gap:10px"><x-erp-icon name="settings" class="green" style="width:18px;height:18px"/> {{ __('Settings') }}</span><span style="font-size:11px">▾</span></summary>
                    <div class="nav-collapse-list">
                        @php $sec = request()->query('section', 'overview'); @endphp
                        <a class="nav-sublink {{ request()->routeIs('platform.settings') && $sec === 'overview' ? 'active' : '' }}" href="{{ route('platform.settings', ['section' => 'overview']) }}">» Settings Center</a>
                        <a class="nav-sublink {{ request()->routeIs('platform.settings.general') ? 'active' : '' }}" href="{{ route('platform.settings.general') }}">» General</a>
                        <a class="nav-sublink {{ $sec === 'menu-builder' ? 'active' : '' }}" href="{{ route('platform.settings', ['section' => 'menu-builder']) }}">» Menu Builder</a>
                        <a class="nav-sublink {{ $sec === 'roles' ? 'active' : '' }}" href="{{ route('platform.settings', ['section' => 'roles']) }}">» Platform Roles</a>
                        <a class="nav-sublink {{ $sec === 'payment-settings' ? 'active' : '' }}" href="{{ route('platform.settings', ['section' => 'payment-settings']) }}">» Payments</a>
                        <a class="nav-sublink {{ $sec === 'sms-gateways' ? 'active' : '' }}" href="{{ route('platform.settings', ['section' => 'sms-gateways']) }}">» SMS</a>
                        <a class="nav-sublink {{ $sec === 'notifications' ? 'active' : '' }}" href="{{ route('platform.settings', ['section' => 'notifications']) }}">» Notifications</a>
                        <a class="nav-sublink {{ $sec === 'appearance' ? 'active' : '' }}" href="{{ route('platform.settings', ['section' => 'appearance']) }}">» Appearance</a>
                        <a class="nav-sublink {{ $sec === 'face-vectors' ? 'active' : '' }}" href="{{ route('platform.settings', ['section' => 'face-vectors']) }}">» Face Vectors</a>
                    </div>
                </details>
                @endif
                @if($u->hasPermission('platform.comms'))<a class="nav-link {{ request()->routeIs('platform.comms*') ? 'active' : '' }}" href="{{ route('platform.comms') }}"><x-erp-icon name="mail" class="amber"/> {{ __('Comms Wallet') }}</a>@endif
                @if($u->hasPermission('platform.api-docs'))<a class="nav-link {{ request()->routeIs('platform.api-docs') ? 'active' : '' }}" href="{{ route('platform.api-docs') }}"><x-erp-icon name="code" class="rose"/> {{ __('API Docs') }}</a>@endif
                @if($u->hasPermission('platform.tickets'))<a class="nav-link {{ request()->routeIs('platform.tickets*') ? 'active' : '' }}" href="{{ route('platform.tickets') }}"><x-erp-icon name="support" class="violet"/> {{ __('Support Tickets') }}</a>@endif
                @if($isPlatformMode)<a class="nav-link {{ request()->routeIs('suite.navigator') ? 'active' : '' }}" href="{{ route('suite.navigator') }}"><x-erp-icon name="grid" class="cyan"/> {{ __('ERP Navigator') }}</a>@endif
            </div>
            @if(!$isPlatformMode)
                @if($u->hasPermission('module.fees'))
                <details class="nav-collapse" @if(request()->routeIs('suite.fees.*') || request()->route('module') === 'late_fine_rules') open @endif>
                    <summary><span style="display:flex;align-items:center;gap:10px"><x-erp-icon name="wallet" class="green" style="width:18px;height:18px"/> {{ __('Finance & Fees') }}</span><span style="font-size:11px">▾</span></summary>
                    <div class="nav-collapse-list">
                        @php $ftab = request()->query('tab', 'dashboard'); @endphp
                        <a class="nav-sublink {{ request()->routeIs('suite.fees.workspace') && $ftab === 'dashboard' ? 'active' : '' }}" href="{{ route('suite.fees.workspace', ['tab' => 'dashboard']) }}">» {{ __('Fees Dashboard') }}</a>
                        @if($u->hasPermission('records.write'))
                            <a class="nav-sublink {{ $ftab === 'collect' ? 'active' : '' }}" href="{{ route('suite.fees.workspace', ['tab' => 'collect']) }}">» {{ __('Collect Fees') }}</a>
                        @endif
                        <a class="nav-sublink {{ $ftab === 'due' ? 'active' : '' }}" href="{{ route('suite.fees.workspace', ['tab' => 'due']) }}">» {{ __('Search Due Fees') }}</a>
                        <a class="nav-sublink {{ $ftab === 'challans' ? 'active' : '' }}" href="{{ route('suite.fees.workspace', ['tab' => 'challans']) }}">» {{ __('Fee Challans') }}</a>
                        @if($u->hasPermission('records.write'))
                            <a class="nav-sublink {{ $ftab === 'transactions' ? 'active' : '' }}" href="{{ route('suite.fees.workspace', ['tab' => 'transactions']) }}">» {{ __('All Transactions') }}</a>
                            <a class="nav-sublink {{ $ftab === 'online' ? 'active' : '' }}" href="{{ route('suite.fees.workspace', ['tab' => 'online']) }}">» {{ __('Online Transactions') }}</a>
                            <a class="nav-sublink {{ $ftab === 'assign' ? 'active' : '' }}" href="{{ route('suite.fees.workspace', ['tab' => 'assign']) }}">» {{ __('Assign Fees') }}</a>
                            <a class="nav-sublink {{ $ftab === 'carry-forward' ? 'active' : '' }}" href="{{ route('suite.fees.workspace', ['tab' => 'carry-forward']) }}">» {{ __('Fees Carry Forward') }}</a>
                            <a class="nav-sublink {{ $ftab === 'groups' ? 'active' : '' }}" href="{{ route('suite.fees.workspace', ['tab' => 'groups']) }}">» {{ __('Fee Groups') }}</a>
                            <a class="nav-sublink {{ $ftab === 'discounts' ? 'active' : '' }}" href="{{ route('suite.fees.workspace', ['tab' => 'discounts']) }}">» {{ __('Fees Discount') }}</a>
                            <a class="nav-sublink {{ $ftab === 'types' ? 'active' : '' }}" href="{{ route('suite.fees.workspace', ['tab' => 'types']) }}">» {{ __('Fee Types') }}</a>
                            <a class="nav-sublink {{ $ftab === 'due-slip' ? 'active' : '' }}" href="{{ route('suite.fees.workspace', ['tab' => 'due-slip']) }}">» {{ __('Generate Due Slip') }}</a>
                            <a class="nav-sublink {{ $ftab === 'due-history' ? 'active' : '' }}" href="{{ route('suite.fees.workspace', ['tab' => 'due-history']) }}">» {{ __('Due Slip History') }}</a>
                            <a class="nav-sublink {{ $ftab === 'audit' ? 'active' : '' }}" href="{{ route('suite.fees.workspace', ['tab' => 'audit']) }}">» {{ __('Fee Data Audit') }}</a>
                            @if(\App\Support\ImportUndoAuth::canAccessImportHub($u))
                                <a class="nav-sublink {{ request()->routeIs('suite.import-hub') ? 'active' : '' }}" href="{{ route('suite.import-hub') }}">» {{ __('Import Center') }}</a>
                            @endif
                        @endif
                        @if($u->hasPermission('module.late_fine_rules'))
                            <a class="nav-sublink {{ request()->route('module') === 'late_fine_rules' ? 'active' : '' }}" href="{{ route('erp.index', 'late_fine_rules') }}">» {{ __('Late Fine Rules') }}</a>
                        @endif
                    </div>
                </details>
                @endif
                @php
                    $moduleSubmenus = [
                        'students' => [
                            ['label' => 'Students Register', 'route' => 'erp.index', 'param' => 'students', 'active' => request()->route('module') === 'students', 'show' => true],
                            ['label' => 'ID Cards', 'route' => 'suite.id-cards', 'param' => null, 'active' => request()->routeIs('suite.id-cards'), 'show' => true],
                            ['label' => 'Promotions', 'route' => 'suite.promotions', 'param' => null, 'active' => request()->routeIs('suite.promotions'), 'show' => $u->hasPermission('records.write')],
                        ],
                        'attendance' => [
                            ['label' => 'Daily Attendance', 'route' => 'erp.index', 'param' => 'attendance', 'active' => request()->route('module') === 'attendance', 'show' => true],
                            ['label' => 'QR & Biometric', 'route' => 'suite.smart-attendance', 'param' => null, 'active' => request()->routeIs('suite.smart-attendance'), 'show' => true],
                        ],
                        'results' => [
                            ['label' => 'Results & Marks', 'route' => 'erp.index', 'param' => 'results', 'active' => request()->route('module') === 'results', 'show' => true],
                            ['label' => 'Holistic Progress Card', 'route' => 'suite.hpc', 'param' => null, 'active' => request()->routeIs('suite.hpc'), 'show' => true],
                            ['label' => 'Certificates', 'route' => 'suite.certificates', 'param' => null, 'active' => request()->routeIs('suite.certificates'), 'show' => true],
                        ],
                        'library' => [
                            ['label' => 'Book Catalog', 'route' => 'erp.index', 'param' => 'library', 'active' => request()->route('module') === 'library', 'show' => true],
                            ['label' => 'Library Issues', 'route' => 'suite.library-issues', 'param' => null, 'active' => request()->routeIs('suite.library-issues'), 'show' => true],
                        ],
                        'transport' => [
                            ['label' => 'Transport Routes', 'route' => 'erp.index', 'param' => 'transport', 'active' => request()->route('module') === 'transport', 'show' => true],
                            ['label' => 'Transport Boarding', 'route' => 'suite.transport-boarding', 'param' => null, 'active' => request()->routeIs('suite.transport-boarding'), 'show' => true],
                        ],
                        'hostels' => [
                            ['label' => 'Hostel Rooms', 'route' => 'erp.index', 'param' => 'hostels', 'active' => request()->route('module') === 'hostels', 'show' => true],
                            ['label' => 'Hostel Beds', 'route' => 'suite.hostel-allocations', 'param' => null, 'active' => request()->routeIs('suite.hostel-allocations'), 'show' => true],
                        ],
                        'labs' => [
                            ['label' => 'Laboratories', 'route' => 'erp.index', 'param' => 'labs', 'active' => request()->route('module') === 'labs', 'show' => true],
                            ['label' => 'Lab Issue Desk', 'route' => 'suite.lab-desk', 'param' => null, 'active' => request()->routeIs('suite.lab-desk'), 'show' => true],
                        ],
                        'rooms' => [
                            ['label' => 'Rooms Directory', 'route' => 'erp.index', 'param' => 'rooms', 'active' => request()->route('module') === 'rooms', 'show' => true],
                            ['label' => 'Room Bookings', 'route' => 'suite.room-bookings', 'param' => null, 'active' => request()->routeIs('suite.room-bookings'), 'show' => true],
                            ['label' => 'Free-Room Finder', 'route' => 'suite.rooms-finder', 'param' => null, 'active' => request()->routeIs('suite.rooms-finder'), 'show' => true],
                        ],
                        'alumni' => [
                            ['label' => 'Alumni Register', 'route' => 'erp.index', 'param' => 'alumni', 'active' => request()->route('module') === 'alumni', 'show' => true],
                            ['label' => 'Alumni Reunions', 'route' => 'suite.reunions', 'param' => null, 'active' => request()->routeIs('suite.reunions'), 'show' => true],
                        ],
                        'canteen_wallets' => [
                            ['label' => 'Canteen Wallets', 'route' => 'erp.index', 'param' => 'canteen_wallets', 'active' => request()->route('module') === 'canteen_wallets', 'show' => true],
                            ['label' => 'Canteen POS', 'route' => 'suite.canteen-pos', 'param' => null, 'active' => request()->routeIs('suite.canteen-pos'), 'show' => true],
                        ],
                    ];
                @endphp
                @foreach(collect(config('erp'))->except(['schools'])->groupBy(3, preserveKeys: true) as $group => $items)
                    @php $visibleItems = $items->filter(fn ($item, $k) => $u->hasPermission('module.'.$k)); @endphp
                    @if($visibleItems->isNotEmpty())
                    <div class="nav-group"><p>{{ $group }}</p>
                        @foreach($visibleItems as $key => [$label, $symbol, $tone])
                            @php
                                $subItems = isset($moduleSubmenus[$key])
                                    ? array_values(array_filter($moduleSubmenus[$key], fn ($s) => $s['show']))
                                    : [];
                                $subOpen = collect($subItems)->contains(fn ($s) => $s['active']);
                            @endphp
                            @if(!empty($subItems))
                                <details class="nav-collapse" {{ $subOpen ? 'open' : '' }}>
                                    <summary>
                                        <span style="display:flex;align-items:center;gap:10px"><x-erp-icon :name="$symbol" :class="$tone"/> {{ __($label) }}</span>
                                        <span style="font-size:11px">▾</span>
                                    </summary>
                                    <div class="nav-collapse-list">
                                        @foreach($subItems as $sub)
                                            <a class="nav-sublink {{ $sub['active'] ? 'active' : '' }}" href="{{ $sub['param'] !== null ? route($sub['route'], $sub['param']) : route($sub['route']) }}">» {{ __($sub['label']) }}</a>
                                        @endforeach
                                    </div>
                                </details>
                            @else
                                <a class="nav-link {{ request()->route('module') === $key ? 'active' : '' }}" href="{{ route('erp.index', $key) }}"><x-erp-icon :name="$symbol" :class="$tone"/> {{ __($label) }}</a>
                            @endif
                        @endforeach
                    </div>
                    @endif
                @endforeach
                @php
                    $suiteItems = [
                        ['suite.navigator', 'ERP Navigator', 'grid', 'cyan', true],
                        ['suite.fees.workspace', 'Finance & Fees Hub', 'wallet', 'green', $u->hasPermission('module.fees')],
                        ['suite.reports-360', '360° Reports', 'chart', 'teal', $u->hasPermission('reports.view')],
                        ['suite.hpc', 'Holistic Progress Card', 'badge', 'violet', $u->hasPermission('module.results')],
                        ['suite.canteen-pos', 'Canteen POS', 'wallet', 'amber', $u->hasPermission('module.canteen_wallets')],
                        ['suite.id-cards', 'ID Cards', 'user', 'blue', $u->hasPermission('module.students')],
                        ['suite.ai-assistant', 'AI Assistant', 'activity', 'rose', true],
                        ['suite.import-hub', 'Import Hub', 'database', 'green', \App\Support\ImportUndoAuth::canAccessImportHub($u)],
                        ['suite.undo-center', 'Undo Center', 'lock', 'amber', \App\Support\ImportUndoAuth::canAccessUndoCenter($u)],
                        ['suite.apps-center', 'Apps Center', 'globe', 'cyan', !$u->isStudentParent()],
                        ['suite.certificates', 'Certificates', 'file', 'violet', $u->hasPermission('module.results')],
                        ['suite.lab-desk', 'Lab Issue Desk', 'puzzle', 'green', $u->hasPermission('module.labs')],
                        ['suite.room-bookings', 'Room Bookings', 'calendar', 'blue', $u->hasPermission('module.rooms')],
                        ['suite.reunions', 'Alumni Reunions', 'users', 'amber', $u->hasPermission('module.alumni')],
                        ['suite.library-issues', 'Library Issues', 'book', 'teal', $u->hasPermission('module.library')],
                        ['suite.transport-boarding', 'Transport Boarding', 'bus', 'amber', $u->hasPermission('module.transport')],
                        ['suite.hostel-allocations', 'Hostel Beds', 'school', 'cyan', $u->hasPermission('module.hostels')],
                        ['suite.promotions', 'Promotions', 'arrow', 'rose', $u->hasPermission('module.students') && $u->hasPermission('records.write')],
                        ['suite.smart-attendance', 'QR & Biometric', 'check', 'green', $u->hasPermission('module.attendance')],
                    ];
                    $visibleSuite = array_filter($suiteItems, fn ($s) => $s[4]);
                @endphp
                @if(!empty($visibleSuite))
                <div class="nav-group"><p>School Suite</p>
                    @foreach($visibleSuite as [$rName, $sLabel, $sIcon, $sTone])
                        <a class="nav-link {{ request()->routeIs($rName) ? 'active' : '' }}" href="{{ route($rName) }}"><x-erp-icon :name="$sIcon" :class="$sTone"/> {{ __($sLabel) }}</a>
                    @endforeach
                </div>
                @endif
            @endif
        </nav>
        <div class="sidebar-footer"><span class="online-dot"></span> Platform Console v3.8.0</div>
    </aside>
    <div class="workspace">
        <header class="topbar">
            <div class="breadcrumb">
                <button type="button" class="icon-button" data-sidebar aria-controls="sidebar" aria-label="Toggle menu"><x-erp-icon name="menu"/></button>
                <a href="{{ route('dashboard') }}" class="crumb-root">{{ __('Platform') }}</a><span class="slash">/</span><strong>@yield('title', __('Dashboard'))</strong>
                @if(session('impersonating_school_name'))
                    <span class="badge cyan" style="margin-left:8px">Viewing: {{ session('impersonating_school_name') }}</span>
                    <form method="post" action="{{ route('platform.impersonate.exit') }}" style="display:inline">@csrf<button class="text-link" style="background:none;border:0;margin-left:4px">Exit</button></form>
                @endif
            </div>
            @php
                $locales = [
                    'en' => 'English',
                    'hi' => 'हिन्दी (Hindi)',
                    'bn' => 'বাংলা (Bengali)',
                    'te' => 'తెలుగు (Telugu)',
                    'mr' => 'मराठी (Marathi)',
                    'ta' => 'தமிழ் (Tamil)',
                    'gu' => 'ગુજરાતી (Gujarati)',
                    'kn' => 'ಕನ್ನಡ (Kannada)',
                    'ml' => 'മലയാളം (Malayalam)',
                    'pa' => 'ਪੰਜਾਬੀ (Punjabi)',
                    'or' => 'ଓଡ଼ିଆ (Odia)',
                    'ur' => 'اردو (Urdu)',
                ];
                $currentLocale = app()->getLocale();
                $notifSid = \App\Support\SchoolContext::userScope($u) === 'school'
                    ? ($u->school_id ? (int) $u->school_id : -1)
                    : (session('impersonating_school_id') ? (int) session('impersonating_school_id') : null);
                $recentAlerts = ($notifSid === -1 || $u->isStudentParent())
                    ? collect()
                    : \Illuminate\Support\Facades\DB::table('erp_activity')
                        ->when($notifSid !== null, fn ($q) => $q->where('school_id', $notifSid))
                        ->latest('id')
                        ->limit(5)
                        ->get();
                $lastReadNotifId = (int) (session('notif_last_read_id') ?: request()->cookie('notif_last_read_id', 0));
                $unreadAlertsCount = $recentAlerts->where('id', '>', $lastReadNotifId)->count();
            @endphp
            <div class="heading-actions">
                <div class="dropdown">
                    <button type="button" class="live-pill topbar-pill" data-dropdown-toggle aria-haspopup="true" title="Switch language">
                        <x-erp-icon name="globe" style="width:14px;height:14px"/>
                        <span>{{ $locales[$currentLocale] ?? 'English' }}</span>
                        <span class="caret-sm">▾</span>
                    </button>
                    <div class="dropdown-menu" data-dropdown-menu hidden>
                        @foreach($locales as $code => $label)
                            <form method="post" action="{{ route('locale.set') }}">
                                @csrf
                                <input type="hidden" name="locale" value="{{ $code }}">
                                <button type="submit" class="dropdown-item {{ $currentLocale === $code ? 'is-active' : '' }}">
                                    <span>{{ $label }}</span>
                                    @if($currentLocale === $code)<span style="margin-left:auto;color:#0284c7">✓</span>@endif
                                </button>
                            </form>
                        @endforeach
                    </div>
                </div>

                <div class="dropdown">
                    <button type="button" class="live-pill topbar-pill" data-dropdown-toggle aria-haspopup="true" title="{{ __('Theme') }}">
                        <span style="width:10px;height:10px;border-radius:50%;background:{{ $themeAccent }};display:inline-block"></span>
                        <span>{{ __('Theme') }}</span>
                        <span class="caret-sm">▾</span>
                    </button>
                    <div class="dropdown-menu" data-dropdown-menu hidden style="min-width:205px">
                        <div class="dropdown-head">
                            <strong>{{ __('Theme') }}</strong>
                            <span>{{ $sessionMode === 'dark' ? __('Dark Mode') : __('Light Mode') }}</span>
                        </div>
                        <form method="post" action="{{ route('theme.set') }}">
                            @csrf
                            <input type="hidden" name="mode" value="{{ $sessionMode === 'dark' ? 'light' : 'dark' }}">
                            <button type="submit" class="dropdown-item">
                                <span>{{ $sessionMode === 'dark' ? '☀ ' . __('Light Mode') : '🌙 ' . __('Dark Mode') }}</span>
                            </button>
                        </form>
                        <div class="dropdown-sep"></div>
                        @foreach($themeCatalog as $tKey => [$tLabel, $tColor, $tSide])
                            <form method="post" action="{{ route('theme.set') }}">
                                @csrf
                                <input type="hidden" name="theme" value="{{ $tKey }}">
                                <button type="submit" class="dropdown-item {{ $sessionTheme === $tKey ? 'is-active' : '' }}">
                                    <span style="width:12px;height:12px;border-radius:50%;background:{{ $tColor }};display:inline-block"></span>
                                    <span>{{ $tLabel }}</span>
                                    @if($sessionTheme === $tKey)<span style="margin-left:auto;color:#0284c7">✓</span>@endif
                                </button>
                            </form>
                        @endforeach
                    </div>
                </div>

                <div class="dropdown">
                    <button type="button" class="icon-button topbar-icon-btn" data-dropdown-toggle aria-haspopup="true" title="Recent activity & notifications" aria-label="Notifications">
                        <x-erp-icon name="bell"/>
                        @if($unreadAlertsCount > 0)<span class="notif-dot" aria-hidden="true"></span>@endif
                    </button>
                    <div class="dropdown-menu wide" data-dropdown-menu hidden>
                        <div class="dropdown-head">
                            <strong>{{ __('Live Notifications') }}</strong>
                            @if($unreadAlertsCount > 0)
                                <form method="post" action="{{ route('notifications.read') }}" style="margin:0">
                                    @csrf
                                    <button type="submit" class="text-link" style="background:none;border:0;padding:0;font-size:11px">Mark all read ({{ $unreadAlertsCount }})</button>
                                </form>
                            @else
                                <span>All caught up</span>
                            @endif
                        </div>
                        @forelse($recentAlerts as $alert)
                            <div class="notif-item" style="{{ $alert->id > $lastReadNotifId ? 'background:rgba(2,132,199,.06);border-radius:7px' : 'opacity:.78' }}">
                                <span class="notif-bullet" style="{{ $alert->id > $lastReadNotifId ? '' : 'background:#94a3b8' }}"></span>
                                <div>
                                    <strong>{{ $alert->event }}</strong>
                                    <small>{{ $alert->actor ?? 'System' }} · {{ \Illuminate\Support\Carbon::parse($alert->created_at)->diffForHumans() }}</small>
                                </div>
                            </div>
                        @empty
                            <div class="notif-empty">No recent notifications.</div>
                        @endforelse
                        @if($u->hasPermission('reports.login-logs'))
                            <div class="dropdown-sep"></div>
                            <a class="dropdown-item" href="{{ route('platform.reports.login-logs') }}"><x-erp-icon name="activity" style="width:15px;height:15px"/> View Login &amp; Activity Logs</a>
                        @endif
                    </div>
                </div>

                @if($u->hasPermission('platform.settings'))
                <div class="dropdown">
                    <button type="button" class="icon-button topbar-icon-btn" data-dropdown-toggle aria-haspopup="true" title="Platform Settings" aria-label="Settings">
                        <x-erp-icon name="settings"/>
                    </button>
                    <div class="dropdown-menu" data-dropdown-menu hidden>
                        <a class="dropdown-item" href="{{ route('platform.settings') }}"><x-erp-icon name="settings" style="width:15px;height:15px"/> Settings Center</a>
                        <a class="dropdown-item" href="{{ route('platform.settings.general') }}"><x-erp-icon name="grid" style="width:15px;height:15px"/> General Settings</a>
                        <a class="dropdown-item" href="{{ route('platform.settings', ['section' => 'roles']) }}"><x-erp-icon name="shield" style="width:15px;height:15px"/> Platform Roles</a>
                        <a class="dropdown-item" href="{{ route('platform.settings', ['section' => 'appearance']) }}"><x-erp-icon name="eye" style="width:15px;height:15px"/> Appearance</a>
                    </div>
                </div>
                @endif

                <div class="dropdown">
                    <button type="button" class="icon-button topbar-icon-btn" data-dropdown-toggle aria-haspopup="true" title="Quick Apps" aria-label="Quick Apps">
                        <x-erp-icon name="grid"/>
                    </button>
                    <div class="dropdown-menu wide" data-dropdown-menu hidden>
                        <div class="dropdown-head">
                            <strong>Quick Launch</strong>
                            <span>JUST eCAMPUS</span>
                        </div>
                        <div class="dropdown-grid">
                            <a class="dropdown-tile" href="{{ route('dashboard') }}"><x-erp-icon name="grid"/><span>{{ __('Dashboard') }}</span></a>
                            <a class="dropdown-tile" href="{{ route('suite.navigator') }}"><x-erp-icon name="layers"/><span>{{ __('ERP Navigator') }}</span></a>
                            @if($u->hasPermission('reports.view'))
                                <a class="dropdown-tile" href="{{ route('suite.reports-360') }}"><x-erp-icon name="chart"/><span>360° {{ __('Reports') }}</span></a>
                            @endif
                            <a class="dropdown-tile" href="{{ route('suite.ai-assistant') }}"><x-erp-icon name="activity"/><span>AI Assistant</span></a>
                            @if($u->hasPermission('platform.schools'))
                                <a class="dropdown-tile" href="{{ route('platform.schools') }}"><x-erp-icon name="school"/><span>{{ __('Schools') }}</span></a>
                            @endif
                            @if($u->hasPermission('platform.tickets'))
                                <a class="dropdown-tile" href="{{ route('platform.tickets') }}"><x-erp-icon name="support"/><span>{{ __('Tickets') }}</span></a>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="dropdown">
                    <button type="button" class="profile-trigger" data-dropdown-toggle aria-haspopup="true" aria-label="Account menu">
                        <span class="avatar">{{ mb_strtoupper(mb_substr($u->name, 0, 2)) }}</span>
                        <span class="profile-name">{{ $u->name }}<small>{{ $u->role ?? 'Super Admin' }}</small></span>
                        <span class="profile-caret">▾</span>
                    </button>
                    <div class="dropdown-menu" data-dropdown-menu hidden style="min-width:210px">
                        <div class="dropdown-user-card">
                            <strong>{{ $u->name }}</strong>
                            <small>{{ $u->email }}</small>
                            <span class="role-chip">{{ $u->role ?? 'Super Admin' }}</span>
                        </div>
                        <div class="dropdown-sep"></div>
                        <a class="dropdown-item" href="{{ route('platform.profile') }}"><x-erp-icon name="user" style="width:15px;height:15px"/> {{ __('Profile') }}</a>
                        @if($u->hasPermission('platform.settings'))
                            <a class="dropdown-item" href="{{ route('platform.settings') }}"><x-erp-icon name="settings" style="width:15px;height:15px"/> {{ __('Settings') }}</a>
                        @endif
                        <div class="dropdown-sep"></div>
                        <form method="post" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item danger"><x-erp-icon name="logout" style="width:15px;height:15px"/> {{ __('Sign out') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>
        <main class="content">
            @if(session('status')) <div class="flash success" role="status">{{ session('status') }}</div> @endif
            @if($errors->any()) <div class="flash error" role="alert">{{ $errors->first() }}</div> @endif
            @yield('content')
        </main>
        <footer class="footer"><span>JUST eCAMPUS · School Management Software</span><span>Platform Console · Version 3.8.0</span></footer>
    </div>
@endguest
</body>
</html>
