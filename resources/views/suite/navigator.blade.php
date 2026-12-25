@extends('erp.layout')
@section('title', 'Explore Your School ERP')
@section('content')
@php
    $flatModules = $modules->flatten(1);
    $totalModules = $flatModules->count();
    $totalRecords = $flatModules->sum('count');
    $u = auth()->user();
@endphp

<div class="page-heading">
    <div>
        <h1>Explore Your School ERP</h1>
        <p>Guided map of every module &amp; workspace available to your role — search, filter, or jump right in.</p>
    </div>
    <div class="heading-actions">
        <span class="live-pill"><strong>{{ $totalModules }}</strong> Modules</span>
        <span class="live-pill"><strong>{{ number_format($totalRecords) }}</strong> Records</span>
        <span class="live-pill"><strong>{{ $modules->count() }}</strong> Categories</span>
    </div>
</div>

{{-- Interactive Architecture Map --}}
<section class="card" style="margin-bottom:16px">
    <header class="card-header" style="min-height:52px">
        <div style="display:flex;align-items:center;gap:8px">
            <x-erp-icon name="layers" style="color:var(--accent);width:17px;height:17px"/>
            <div>
                <h2 style="font-size:14.5px;margin:0">Interactive ERP Architecture</h2>
                <p style="margin:2px 0 0">Every enabled module connected to your campus core</p>
            </div>
        </div>
        <span class="badge violet">{{ $school->name ?? 'JUST eCAMPUS' }}</span>
    </header>
    <div class="card-body nav-arch-wrap">
        @php
            $archSample = $flatModules->take(12);
            $archLeftCount = (int) ceil($archSample->count() / 2);
        @endphp
        <div class="nav-arch-col">
            @foreach($archSample->take($archLeftCount) as $leftMod)
                <a href="{{ route('erp.index', $leftMod['key']) }}" class="nav-chip">
                    <x-erp-icon :name="$leftMod['icon']" style="width:14px;height:14px;color:var(--accent)"/>
                    <span>{{ $leftMod['label'] }}</span>
                    <small>{{ number_format($leftMod['count']) }}</small>
                </a>
            @endforeach
        </div>

        <div class="nav-arch-core">
            <div class="nav-arch-orb">
                <span class="nav-core-tag">CAMPUS CORE</span>
                <strong>{{ $school->name ?? 'JUST eCAMPUS' }}</strong>
                <small>{{ $totalModules }} Modules · {{ number_format($totalRecords) }} Records</small>
            </div>
        </div>

        <div class="nav-arch-col">
            @foreach($archSample->skip($archLeftCount) as $rightMod)
                <a href="{{ route('erp.index', $rightMod['key']) }}" class="nav-chip">
                    <x-erp-icon :name="$rightMod['icon']" style="width:14px;height:14px;color:var(--accent)"/>
                    <span>{{ $rightMod['label'] }}</span>
                    <small>{{ number_format($rightMod['count']) }}</small>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- School Suite Power Tools --}}
@if(isset($suiteTools) && $suiteTools->isNotEmpty())
<section class="card" style="margin-bottom:16px">
    <header class="card-header" style="min-height:48px">
        <div style="display:flex;align-items:center;gap:8px">
            <x-erp-icon name="grid" style="color:var(--accent);width:16px;height:16px"/>
            <h2 style="font-size:14.5px;margin:0">Quick Workspace Hubs</h2>
        </div>
        <span class="badge cyan">{{ $suiteTools->count() }} Hubs</span>
    </header>
    <div class="nav-tools-grid">
        @foreach($suiteTools as $tool)
            <a href="{{ $tool['url'] }}" class="nav-tool-card">
                <span class="tile-icon {{ $tool['tone'] }}" style="width:36px;height:36px"><x-erp-icon :name="$tool['icon']"/></span>
                <div style="min-width:0">
                    <strong style="display:block;font-size:13px">{{ $tool['label'] }}</strong>
                    <small style="color:var(--muted);font-size:11.5px">{{ $tool['desc'] }}</small>
                </div>
            </a>
        @endforeach
    </div>
</section>
@endif

{{-- Search & Category Filter --}}
<section class="card card-body" style="margin-bottom:16px;display:flex;gap:12px;align-items:center;flex-wrap:wrap;justify-content:space-between">
    <div style="display:flex;gap:10px;align-items:center;flex:1;min-width:240px;flex-wrap:wrap">
        <label class="hub-search" style="max-width:340px;flex:1">
            <x-erp-icon name="search"/><input type="search" id="nav-search" placeholder="Search modules... (e.g. Fees, Library, Exams)">
        </label>
        <label style="display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:600;color:var(--muted);cursor:pointer;white-space:nowrap">
            <input type="checkbox" id="nav-has-records" style="width:15px;height:15px"> Has records only
        </label>
        <span id="nav-visible-count" class="badge gray">Showing {{ $totalModules }} / {{ $totalModules }}</span>
    </div>
    <div class="cat-pills" style="margin:0">
        <button type="button" class="cat-pill active" data-nav-cat="all" style="border:0;cursor:pointer">All ({{ $totalModules }})</button>
        @foreach($modules as $grpName => $items)
            <button type="button" class="cat-pill" data-nav-cat="{{ Str::slug($grpName) }}" style="border:0;cursor:pointer">{{ $grpName }} ({{ count($items) }})</button>
        @endforeach
    </div>
</section>

<div id="nav-empty-state" class="card card-body" hidden style="text-align:center;padding:34px 20px;margin-bottom:16px">
    <strong style="display:block;font-size:15px;margin-bottom:6px">No matching modules found</strong>
    <p style="margin:0 0 12px;color:var(--muted);font-size:12.5px">Try clearing your search or switching back to All categories.</p>
    <button type="button" id="nav-reset-btn" class="button primary">Reset Filters</button>
</div>

@foreach($modules as $groupName => $items)
    <section class="card nav-group-card" data-nav-group="{{ Str::slug($groupName) }}" style="margin-bottom:16px">
        <header class="card-header" style="min-height:52px">
            <div><h2 style="margin:0">{{ $groupName }}</h2></div>
            <span class="badge cyan">{{ count($items) }} modules</span>
        </header>
        <div class="module-grid" style="grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;padding:16px">
            @foreach($items as $mod)
                <div class="nav-mod-card" data-nav-label="{{ strtolower($mod['label'].' '.$mod['key'].' '.$groupName) }}" data-nav-count="{{ $mod['count'] }}">
                    <div class="nav-mod-top">
                        <a href="{{ route('erp.index', $mod['key']) }}" class="nav-mod-head">
                            <span class="tile-icon {{ $mod['color'] }}" style="width:36px;height:36px"><x-erp-icon :name="$mod['icon']"/></span>
                            <span style="min-width:0;flex:1">
                                <strong class="nav-mod-title">{{ $mod['label'] }}</strong>
                                <small class="nav-mod-count">{{ number_format($mod['count']) }} {{ Str::plural('record', $mod['count']) }}</small>
                            </span>
                        </a>
                        @if($u->hasPermission('records.write') && $mod['key'] !== 'schools')
                            <a class="nav-quick-add" href="{{ route('erp.index', ['module' => $mod['key'], 'new' => 1]) }}#record-form" title="Add {{ $mod['label'] }}" aria-label="Add {{ $mod['label'] }}">+</a>
                        @endif
                    </div>
                    <div class="nav-mod-foot">
                        @if(!empty($mod['subs']))
                            @foreach($mod['subs'] as [$subLabel, $subUrl])
                                <a class="nav-sub-pill" href="{{ $subUrl }}">{{ $subLabel }}</a>
                            @endforeach
                        @else
                            <a class="nav-open-link" href="{{ route('erp.index', $mod['key']) }}">Open workspace →</a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endforeach

<style>
.nav-arch-wrap{display:grid;grid-template-columns:minmax(200px,260px) auto minmax(200px,260px);align-items:center;justify-content:center;gap:32px;padding:22px;background:radial-gradient(circle at center,color-mix(in srgb,var(--accent) 8%,transparent) 0%,transparent 72%)}
.nav-arch-col{display:grid;gap:7px}
.nav-arch-orb{min-width:170px;border-radius:18px;background:linear-gradient(135deg,var(--accent),var(--accent-dark));color:#fff;display:grid;place-content:center;text-align:center;padding:20px 22px;box-shadow:0 12px 28px rgba(15,23,42,.16)}
.nav-core-tag{font-size:9.5px;font-weight:800;letter-spacing:.1em;opacity:.82;margin-bottom:4px}
.nav-arch-orb strong{font-size:14px;line-height:1.25}
.nav-arch-orb small{font-size:11px;opacity:.9;margin-top:5px}
.nav-chip{display:flex;align-items:center;gap:8px;padding:7px 11px;border:1px solid var(--line);border-radius:8px;background:var(--panel);font-size:12px;font-weight:650;color:var(--ink);transition:border-color .15s,transform .15s}
.nav-chip small{margin-left:auto;color:var(--muted);font-size:11px;font-weight:700}
.nav-chip:hover{border-color:var(--accent);transform:translateY(-1px)}
.nav-tools-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;padding:16px}
.nav-tool-card{display:flex;align-items:center;gap:11px;padding:11px 12px;border:1px solid var(--line);border-radius:10px;background:var(--panel);color:var(--ink);transition:border-color .15s,box-shadow .15s}
.nav-tool-card:hover{border-color:var(--accent);box-shadow:0 6px 16px rgba(15,23,42,.08)}
.nav-mod-card{border:1px solid var(--line);border-radius:11px;padding:13px;background:var(--panel);display:flex;flex-direction:column;justify-content:space-between;gap:10px;transition:border-color .15s,box-shadow .15s,transform .15s}
.nav-mod-card:hover{border-color:var(--accent);box-shadow:0 8px 20px rgba(15,23,42,.06);transform:translateY(-1px)}
.nav-mod-top{display:flex;align-items:flex-start;justify-content:space-between;gap:8px}
.nav-mod-head{display:flex;align-items:center;gap:10px;min-width:0;flex:1;color:var(--ink)}
.nav-mod-title{display:block;font-size:13px;font-weight:700;line-height:1.25;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.nav-mod-head:hover .nav-mod-title{color:var(--accent)}
.nav-mod-count{display:block;color:var(--muted);font-size:11px;margin-top:2px}
.nav-quick-add{width:24px;height:24px;border-radius:6px;border:1px solid var(--line);background:var(--canvas);color:var(--muted);display:inline-grid;place-items:center;font-size:14px;font-weight:700;line-height:1;flex-shrink:0}
.nav-quick-add:hover{border-color:var(--accent);color:var(--accent)}
.nav-mod-foot{display:flex;flex-wrap:wrap;gap:5px;padding-top:8px;border-top:1px solid var(--line);align-items:center}
.nav-sub-pill{display:inline-block;padding:3px 8px;border:1px solid var(--line);border-radius:999px;font-size:10.5px;font-weight:650;color:var(--ink);background:var(--canvas)}
.nav-sub-pill:hover{border-color:var(--accent);color:var(--accent)}
.nav-open-link{font-size:11.5px;font-weight:650;color:var(--muted)}
.nav-mod-card:hover .nav-open-link{color:var(--accent)}
.cat-pill.active{background:var(--accent);color:#fff}
@media(max-width:1020px){.nav-group-card .module-grid,.nav-tools-grid{grid-template-columns:repeat(2,minmax(0,1fr))!important}.nav-arch-wrap{grid-template-columns:1fr;gap:14px}}
@media(max-width:560px){.nav-group-card .module-grid,.nav-tools-grid{grid-template-columns:1fr!important}}
</style>

<script>
(() => {
    const search = document.getElementById('nav-search');
    const hasRec = document.getElementById('nav-has-records');
    const emptyState = document.getElementById('nav-empty-state');
    const visibleBadge = document.getElementById('nav-visible-count');
    const totalMods = {{ $totalModules }};
    const resetBtn = document.getElementById('nav-reset-btn');
    let activeCat = 'all';

    function applyFilter() {
        const q = (search?.value || '').trim().toLowerCase();
        const onlyWithRec = !!hasRec?.checked;
        let totalVisible = 0;

        document.querySelectorAll('.nav-group-card').forEach(grp => {
            const catMatch = activeCat === 'all' || grp.dataset.navGroup === activeCat;
            let visible = 0;
            grp.querySelectorAll('.nav-mod-card').forEach(card => {
                const textOk = q === '' || card.dataset.navLabel.includes(q);
                const recOk = !onlyWithRec || parseInt(card.dataset.navCount || '0', 10) > 0;
                const match = catMatch && textOk && recOk;
                card.hidden = !match;
                if (match) {
                    visible++;
                    totalVisible++;
                }
            });
            grp.hidden = visible === 0;
        });

        if (visibleBadge) visibleBadge.textContent = `Showing ${totalVisible} / ${totalMods}`;
        if (emptyState) emptyState.hidden = totalVisible > 0;
    }

    search?.addEventListener('input', applyFilter);
    hasRec?.addEventListener('change', applyFilter);
    document.querySelectorAll('[data-nav-cat]').forEach(btn => {
        btn.addEventListener('click', () => {
            activeCat = btn.dataset.navCat;
            document.querySelectorAll('[data-nav-cat]').forEach(b => b.classList.toggle('active', b === btn));
            applyFilter();
        });
    });
    resetBtn?.addEventListener('click', () => {
        if (search) search.value = '';
        if (hasRec) hasRec.checked = false;
        activeCat = 'all';
        document.querySelectorAll('[data-nav-cat]').forEach(b => b.classList.toggle('active', b.dataset.navCat === 'all'));
        applyFilter();
    });
})();
</script>
@endsection
