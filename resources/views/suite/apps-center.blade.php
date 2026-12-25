@extends('erp.layout')
@section('title', 'Apps Center')
@section('content')
@php
    $u = auth()->user();
    $apps = [
        [
            'title' => 'Parent & Student App',
            'sub' => 'Flutter Mobile App (iOS & Android)',
            'desc' => 'Real-time attendance, fees, timetable, homework, notices, and GPS bus tracking.',
            'col' => 'cyan',
            'ico' => 'users',
            'cat' => 'mobile',
            'tag' => 'iOS & Android',
            'action_label' => $u->hasPermission('module.notices') ? 'Notices & Updates' : null,
            'action_url' => $u->hasPermission('module.notices') ? route('erp.index', 'notices') : null,
        ],
        [
            'title' => 'Staff & Admin App',
            'sub' => 'Flutter Mobile App (iOS & Android)',
            'desc' => 'Mark attendance, enter exam marks, approve gate passes, and student-teacher chat.',
            'col' => 'violet',
            'ico' => 'badge',
            'cat' => 'mobile',
            'tag' => 'iOS & Android',
            'action_label' => $u->hasPermission('module.attendance') ? 'QR & Biometric' : null,
            'action_url' => $u->hasPermission('module.attendance') ? route('suite.smart-attendance') : null,
        ],
        [
            'title' => 'Dedicated Driver GPS App',
            'sub' => 'Flutter GPS Tracking App',
            'desc' => 'Live route tracking via OpenStreetMap and student boarding alerts.',
            'col' => 'amber',
            'ico' => 'bus',
            'cat' => 'mobile',
            'tag' => 'GPS & Boarding',
            'action_label' => $u->hasPermission('module.transport') ? 'Transport Routes' : null,
            'action_url' => $u->hasPermission('module.transport') ? route('erp.index', 'transport') : null,
        ],
        [
            'title' => 'Campus Biometric Sync Agent',
            'sub' => 'Windows Desktop (.EXE, .NET 8.0)',
            'desc' => 'Syncs ZKTeco & eSSL ADMS attendance punches directly to the cloud.',
            'col' => 'green',
            'ico' => 'lock',
            'cat' => 'desktop',
            'tag' => 'Windows ADMS',
            'action_label' => $u->hasPermission('module.biometric_devices') ? 'Biometric Devices' : null,
            'action_url' => $u->hasPermission('module.biometric_devices') ? route('erp.index', 'biometric_devices') : null,
        ],
    ];
@endphp

<div class="page-heading">
    <div>
        <div class="eyebrow">Connected Campus Ecosystem</div>
        <h1>Apps Center</h1>
        <p>Mobile apps &amp; Windows Biometric Sync Agent distribution hub.</p>
    </div>
    <div class="heading-actions" style="gap:8px">
        @if($u->hasPermission('platform.api-docs'))
            <a href="{{ route('platform.api-docs') }}" class="button secondary">API Docs</a>
        @endif
        @if($u->hasPermission('platform.settings'))
            <a href="{{ route('platform.settings', ['section' => 'app-branding']) }}" class="button btn-cyan">App Branding Settings</a>
        @endif
        <a href="{{ route('suite.navigator') }}" class="button secondary">ERP Navigator</a>
    </div>
</div>

<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">COMPANION APPS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ count($apps) }}</strong></div>
    @if(($biometricCount ?? null) !== null)
        <div class="card card-body"><small style="color:#059669;font-weight:700">BIOMETRIC DEVICES</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($biometricCount) }}</strong></div>
    @endif
    @if(($routesCount ?? null) !== null)
        <div class="card card-body"><small style="color:#d97706;font-weight:700">TRANSPORT ROUTES</small><strong style="font-size:20px;color:#d97706;margin-top:4px;display:block">{{ number_format($routesCount) }}</strong></div>
    @endif
    <div class="card card-body"><small style="color:#0891b2;font-weight:700">CLOUD SYNC</small><strong style="font-size:20px;color:#0891b2;margin-top:4px;display:block">Ready</strong></div>
</div>

<section class="card card-body" style="margin-bottom:16px;display:flex;gap:10px;align-items:center;justify-content:space-between;flex-wrap:wrap">
    <input type="search" id="apps-search" placeholder="Search apps or integrations..." aria-label="Search apps" style="max-width:300px;flex:1;min-width:200px;border:1px solid var(--line);border-radius:8px;padding:8px 11px">
    <div class="cat-pills" style="margin:0">
        <button type="button" class="cat-pill active" data-app-cat="all" style="border:0;cursor:pointer">All (4)</button>
        <button type="button" class="cat-pill" data-app-cat="mobile" style="border:0;cursor:pointer">Mobile Apps (3)</button>
        <button type="button" class="cat-pill" data-app-cat="desktop" style="border:0;cursor:pointer">Desktop &amp; Sync (1)</button>
    </div>
</section>

<div class="grid-3">
    @foreach($apps as $app)
        <section class="card card-body app-hub-card" data-app-cat="{{ $app['cat'] }}" data-app-text="{{ strtolower($app['title'].' '.$app['sub'].' '.$app['desc']) }}" style="display:flex;flex-direction:column;justify-content:space-between;gap:12px">
            <div>
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;margin-bottom:12px">
                    <span class="tile-icon {{ $app['col'] }}"><x-erp-icon :name="$app['ico']"/></span>
                    <span class="badge gray">{{ $app['tag'] }}</span>
                </div>
                <h2 style="margin-bottom:4px">{{ $app['title'] }}</h2>
                <small style="color:var(--muted);display:block;margin-bottom:10px">{{ $app['sub'] }}</small>
                <p style="font-size:13px;color:var(--muted);margin:0">{{ $app['desc'] }}</p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;padding-top:10px;border-top:1px solid var(--line)">
                @if(!empty($app['action_url']))
                    <a href="{{ $app['action_url'] }}" class="button secondary">{{ $app['action_label'] }}</a>
                @endif
                @if($u->hasPermission('platform.settings'))
                    <a href="{{ route('platform.settings', ['section' => 'app-branding']) }}" class="button btn-cyan">Configure &amp; Links</a>
                @endif
            </div>
        </section>
    @endforeach
</div>

<script>
(() => {
    const search = document.getElementById('apps-search');
    let activeCat = 'all';
    function filterApps() {
        const q = (search?.value || '').trim().toLowerCase();
        document.querySelectorAll('.app-hub-card').forEach(card => {
            const catOk = activeCat === 'all' || card.dataset.appCat === activeCat;
            const textOk = q === '' || card.dataset.appText.includes(q);
            card.hidden = !(catOk && textOk);
        });
    }
    search?.addEventListener('input', filterApps);
    document.querySelectorAll('[data-app-cat]').forEach(btn => {
        btn.addEventListener('click', () => {
            activeCat = btn.dataset.appCat;
            document.querySelectorAll('[data-app-cat]').forEach(b => b.classList.toggle('active', b === btn));
            filterApps();
        });
    });
})();
</script>
@endsection
