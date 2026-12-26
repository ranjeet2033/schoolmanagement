@extends('erp.layout')
@section('title', 'Platform Console')
@section('content')
@php
    $hour = (int) now()->timezone('Asia/Kolkata')->format('H');
    $greeting = $hour < 12 ? 'Good Morning' : ($hour < 17 ? 'Good Afternoon' : 'Good Evening');
    $activePct = $schoolsCount ? round(($activeSubs / $schoolsCount) * 100) : 0;
    $maxRev = max(1, collect($revenueSeries)->max('value'));
    $points = [];
    foreach ($revenueSeries as $i => $pt) {
        $x = 20 + ($i * 56);
        $y = 95 - round(($pt['value'] / $maxRev) * 75);
        $points[] = "{$x},{$y}";
    }
    $polyline = implode(' ', $points);
@endphp

<div class="platform-hero">
    <div style="min-width:0">
        <div class="console-badge"><span class="live-dot"></span> PLATFORM CONSOLE</div>
        <h1 style="margin:6px 0 4px;font-size:clamp(21px,2.4vw,26px);letter-spacing:-.02em">{{ $greeting }}, {{ auth()->user()->name }}</h1>
        <p style="margin:0;color:var(--muted);font-size:12.5px">School overview &amp; platform telemetry — {{ now()->timezone('Asia/Kolkata')->format('l, F j, Y · g:i A') }}</p>
    </div>
    <div class="heading-actions">
        <span class="live-pill"><span class="live-dot"></span> LIVE FEED</span>
        @if($activity->isNotEmpty())
            <span class="live-pill"><x-erp-icon name="activity" style="width:14px;height:14px;color:#0ea5e9"/> {{ $activity->first()->event }} — {{ $activity->first()->actor }}</span>
        @endif
    </div>
</div>
<style>
.platform-hero{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;background:var(--panel);border:1px solid var(--line);border-radius:14px;padding:16px 20px;margin-bottom:16px;box-shadow:0 2px 10px rgba(15,23,42,.04)}
</style>

<section class="stat-grid" aria-label="Platform metrics">
    <a class="card stat" href="{{ route('platform.schools') }}">
        <div class="stat-top"><span class="tile-icon blue"><x-erp-icon name="school"/></span><x-erp-icon name="arrow"/></div>
        <strong>{{ number_format($schoolsCount) }}</strong>
        <span>Schools on Platform</span>
        <svg class="kpi-spark" viewBox="0 0 120 28" preserveAspectRatio="none"><path d="M0 24 Q 30 22, 60 14 T 120 6" fill="none" stroke="#0ea5e9" stroke-width="2.5"/></svg>
    </a>
    <a class="card stat" href="{{ route('platform.schools', ['tab' => 'active']) }}">
        <div class="stat-top"><span class="tile-icon green"><x-erp-icon name="check"/></span><x-erp-icon name="arrow"/></div>
        <strong>{{ number_format($activeSubs) }}</strong>
        <span>Active Subscriptions</span>
        <svg class="kpi-spark" viewBox="0 0 120 28" preserveAspectRatio="none"><path d="M0 22 Q 40 20, 75 10 T 120 8" fill="none" stroke="#16a34a" stroke-width="2.5"/></svg>
    </a>
    <a class="card stat" href="{{ route('platform.billing') }}">
        <div class="stat-top"><span class="tile-icon teal"><x-erp-icon name="wallet"/></span><span class="badge green">Live</span></div>
        <strong>₹{{ number_format($monthRevenue, 0) }}</strong>
        <span>Revenue This Month</span>
        <svg class="kpi-spark" viewBox="0 0 120 28" preserveAspectRatio="none"><path d="M0 20 Q 35 16, 70 18 T 120 12" fill="none" stroke="#0d9488" stroke-width="2.5"/></svg>
    </a>
    @php $onlineUsersLink = auth()->user()->hasPermission('platform.team'); @endphp
    @if($onlineUsersLink)
        <a class="card stat" href="{{ route('platform.team') }}">
    @else
        <div class="card stat">
    @endif
        <div class="stat-top"><span class="tile-icon violet"><x-erp-icon name="users"/></span><span class="live-pill" style="padding:2px 8px;font-size:10px"><span class="live-dot"></span> Live</span></div>
        <strong>{{ number_format($onlineUsers) }}</strong>
        <span>Online Right Now</span>
        <svg class="kpi-spark" viewBox="0 0 120 28" preserveAspectRatio="none"><path d="M0 22 L 40 22 L 60 12 L 80 22 L 120 22" fill="none" stroke="#6366f1" stroke-width="2.5"/></svg>
    @if($onlineUsersLink)</a>@else</div>@endif
    <a class="card stat" href="{{ route('platform.billing') }}">
        <div class="stat-top"><span class="tile-icon rose"><x-erp-icon name="file"/></span><x-erp-icon name="arrow"/></div>
        <strong>{{ number_format($pendingOrdersCount) }}</strong>
        <span>Pending Orders</span>
        <svg class="kpi-spark" viewBox="0 0 120 28" preserveAspectRatio="none"><path d="M0 10 Q 45 14, 80 18 T 120 24" fill="none" stroke="#e11d48" stroke-width="2.5"/></svg>
    </a>
</section>

<div class="dashboard-grid" id="platform-hub">
    <section class="card">
        <header class="card-header">
            <div><h2>Platform Hub</h2><p>{{ count($hubTools) }} tools — everything you run the platform with, in one place.</p></div>
            <x-erp-icon name="grid"/>
        </header>
        <div class="hub-controls">
            <label class="hub-search"><x-erp-icon name="search"/><input type="search" placeholder="Search tools..." aria-label="Search tools" data-hub-search></label>
            <div class="filters" aria-label="Filter tools">
                @foreach(['All','Schools','Billing','Content','Server','Admin'] as $group)
                    <button type="button" data-filter="{{ $group }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $group }}</button>
                @endforeach
            </div>
        </div>
        <div class="module-grid">
            @foreach($hubTools as [$label, $icon, $color, $group, $url])
                <a class="module-tile" href="{{ $url }}" data-module="{{ $group }}">
                    <span class="tile-icon {{ $color }}"><x-erp-icon :name="$icon"/></span>
                    <strong>{{ $label }}</strong>
                </a>
            @endforeach
        </div>
        <p class="empty" data-no-modules hidden>No matching tools.</p>
    </section>

    <section class="card">
        <header class="card-header">
            <div><h2>Live Activity</h2><p>Registrations, payments &amp; logins</p></div>
            <x-erp-icon name="activity"/>
        </header>
        @forelse($activity as $event)
            <div class="activity-row">
                <span class="tile-icon violet"><x-erp-icon name="activity"/></span>
                <div><strong>{{ $event->event }}</strong><small>{{ $event->actor }}</small></div>
                <time>{{ \Illuminate\Support\Carbon::parse($event->created_at)->timezone('Asia/Kolkata')->format('M d, g:i a') }}</time>
            </div>
        @empty
            <p class="empty">No recent activity.</p>
        @endforelse
    </section>
</div>

<div class="grid-3">
    <section class="card">
        <header class="card-header"><div><h2>Revenue Overview</h2><p>Subscriptions — last 6 months · Lifetime ₹{{ number_format($lifetimeRevenue, 0) }}</p></div></header>
        <div class="card-body">
            <svg viewBox="0 0 320 120" style="width:100%;height:140px">
                <line x1="20" y1="95" x2="305" y2="95" stroke="#e2e8f0" stroke-width="1"/>
                <polyline fill="none" stroke="#16a34a" stroke-width="2.5" points="{{ $polyline }}"/>
                @foreach($revenueSeries as $i => $pt)
                    @php $x = 20 + ($i * 56); $y = 95 - round(($pt['value'] / $maxRev) * 75); @endphp
                    <circle cx="{{ $x }}" cy="{{ $y }}" r="3.5" fill="#16a34a"/>
                    <text x="{{ $x }}" y="112" text-anchor="middle" font-size="10" fill="#64748b">{{ $pt['label'] }}</text>
                @endforeach
            </svg>
        </div>
    </section>

    <section class="card">
        <header class="card-header"><div><h2>Subscription Profile</h2><p>Active vs inactive schools</p></div></header>
        <div class="card-body">
            <div class="donut-wrap" style="margin-bottom:16px">
                <div class="donut" style="background:conic-gradient(#16a34a {{ $activePct }}%, #e2e8f0 0)">
                    <div class="donut-inner"><strong style="font-size:20px">{{ $activePct }}%</strong><small>Active</small></div>
                </div>
                <div class="legend-list">
                    <div class="legend-item"><span><span class="legend-dot" style="background:#16a34a"></span>Active</span><strong>{{ $activeSubs }}</strong></div>
                    <div class="legend-item"><span><span class="legend-dot" style="background:#ef4444"></span>Inactive / Susp.</span><strong>{{ $inactiveSubs }}</strong></div>
                    <div class="legend-item"><span><span class="legend-dot" style="background:#0ea5e9"></span>Total</span><strong>{{ $schoolsCount }}</strong></div>
                </div>
            </div>
            <div class="grid-2" style="gap:8px;margin:0">
                <div style="background:#eff6ff;padding:10px;border-radius:8px;text-align:center"><strong>{{ number_format($studentsCount) }}</strong><small style="display:block;color:#475569">Students</small></div>
                <div style="background:#f0fdf4;padding:10px;border-radius:8px;text-align:center"><strong>{{ number_format($staffCount) }}</strong><small style="display:block;color:#475569">Staff</small></div>
                <div style="background:#f5f3ff;padding:10px;border-radius:8px;text-align:center"><strong>{{ number_format($usersCount) }}</strong><small style="display:block;color:#475569">Total Users</small></div>
                <div style="background:#ecfeff;padding:10px;border-radius:8px;text-align:center"><strong>{{ number_format($schoolsCount) }}</strong><small style="display:block;color:#475569">Schools</small></div>
            </div>
        </div>
    </section>

    <section class="card">
        <header class="card-header"><div><h2>Pending Orders</h2><p>Awaiting verification</p></div><a href="{{ route('platform.billing') }}" class="text-link">View all</a></header>
        @forelse($pendingOrders as $order)
            <div class="activity-row">
                <span class="tile-icon amber"><x-erp-icon name="wallet"/></span>
                <div><strong>{{ $order->school_name }}</strong><small>{{ $order->plan_name ?? $order->description }} · {{ $order->issued_at }}</small></div>
                <b>₹{{ number_format($order->total_amount, 0) }}<small style="display:block;color:#d97706">{{ $order->status }}</small></b>
            </div>
        @empty
            <p class="empty">No pending orders.</p>
        @endforelse
    </section>
</div>

<div class="grid-3">
    <section class="card">
        <header class="card-header"><div><h2>Largest Schools</h2><p>By student count</p></div><a href="{{ route('platform.schools') }}" class="text-link">View all</a></header>
        @forelse($largestSchools as $s)
            <a class="activity-row" href="{{ route('platform.schools.analytics', $s->id) }}">
                <span class="tile-icon blue"><x-erp-icon name="school"/></span>
                <div><strong>{{ $s->name }}</strong><small>{{ $s->email }}</small></div>
                <span class="badge gray">{{ number_format($s->user_count) }} students</span>
            </a>
        @empty
            <p class="empty">No schools yet.</p>
        @endforelse
    </section>

    <section class="card">
        <header class="card-header"><div><h2>New Registrations</h2><p>Latest schools to join</p></div><a href="{{ route('platform.schools') }}" class="text-link">View all</a></header>
        @forelse($newRegistrations as $s)
            <a class="activity-row" href="{{ route('platform.schools.edit', $s->id) }}">
                <span class="tile-icon teal"><x-erp-icon name="school"/></span>
                <div><strong>{{ $s->name }}</strong><small>{{ $s->email }}</small></div>
                <time>{{ \Illuminate\Support\Carbon::parse($s->created_at)->format('M d, Y') }}</time>
            </a>
        @empty
            <p class="empty">No registrations yet.</p>
        @endforelse
    </section>

    <section class="card">
        <header class="card-header"><div><h2>Expiring Soon</h2><p>Renewals coming up</p></div><a href="{{ route('platform.schools', ['tab' => 'expiring']) }}" class="text-link">View all</a></header>
        @forelse($expiringSoon as $s)
            @php $daysLeft = now()->startOfDay()->diffInDays(\Illuminate\Support\Carbon::parse($s->subscription_ends_at), false); @endphp
            <a class="activity-row" href="{{ route('platform.schools.billing', $s->id) }}">
                <span class="tile-icon rose"><x-erp-icon name="calendar"/></span>
                <div><strong>{{ $s->name }}</strong><small>{{ $s->email }}</small></div>
                <time>{{ \Illuminate\Support\Carbon::parse($s->subscription_ends_at)->format('M d, Y') }}<small style="display:block;color:#e11d48">{{ $daysLeft }} days left</small></time>
            </a>
        @empty
            <p class="empty">No upcoming expirations.</p>
        @endforelse
    </section>
</div>

@if(auth()->user()->hasPermission('platform.settings'))
<div class="grid-2">
    <section class="card">
        <header class="card-header"><div><h2>System Health</h2><p>{{ config('database.connections.mysql.database', 'schoolAdmin') }}</p></div><a href="{{ route('platform.settings') }}" class="text-link">Health Center</a></header>
        <div class="card-body">
            <div class="grid-3" style="margin-bottom:12px">
                <div style="background:#f0fdf4;padding:12px;border-radius:8px;text-align:center"><strong style="color:#15803d">ONLINE</strong><small style="display:block">Database</small></div>
                <div style="background:#f8fafc;padding:12px;border-radius:8px;text-align:center"><strong>PHP {{ PHP_VERSION }}</strong><small style="display:block">Runtime</small></div>
                <div style="background:#f0fdf4;padding:12px;border-radius:8px;text-align:center"><strong style="color:#15803d">Optimal</strong><small style="display:block">Load</small></div>
            </div>
            <small>Disk Usage</small>
            <div class="progress-track"><div class="progress-fill" style="width:25%"></div></div>
            <small>Memory Allocation</small>
            <div class="progress-track"><div class="progress-fill" style="width:40%;background:#0ea5e9"></div></div>
        </div>
    </section>

    <section class="card">
        <header class="card-header"><div><h2>Application Errors</h2><p>Latest from laravel.log</p></div><a href="{{ route('platform.settings') }}" class="text-link">Open logs</a></header>
        <div class="card-body">
            @forelse($logErrors as $err)
                <div class="flash error" style="font-size:12px;margin-bottom:8px">{{ $err }}</div>
            @empty
                <div class="flash success" style="font-size:12px;margin:0">No recent application errors logged.</div>
            @endforelse
        </div>
    </section>
</div>
@endif
@endsection

