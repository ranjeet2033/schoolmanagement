@extends('erp.layout')
@section('title', $school->name ?? 'School Dashboard')
@section('content')
@php
    $hour = (int) now()->timezone('Asia/Kolkata')->format('H');
    $greeting = $hour < 12 ? 'Good Morning' : ($hour < 17 ? 'Good Afternoon' : 'Good Evening');
    $maxFin = max(1, collect($financialSeries)->max('value'));
    $pts = [];
    foreach ($financialSeries as $idx => $pt) {
        $x = 24 + ($idx * 34);
        $y = 148 - round(($pt['value'] / $maxFin) * 124);
        $pts[] = "{$x},{$y}";
    }
    $finLine = implode(' ', $pts);
    $finArea = "24,148 {$finLine} " . (24 + (max(0, count($financialSeries) - 1) * 34)) . ",148";
@endphp

<div class="page-heading" style="margin-bottom:16px">
    <div>
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px">
            <h1 style="font-size:clamp(22px,2.5vw,28px)">{{ $greeting }}, {{ auth()->user()->name }}</h1>
            <span class="badge rose" style="font-size:9.5px">SCHOOL WORKSPACE</span>
        </div>
        <p style="font-size:12.5px">
            <x-erp-icon name="school" style="width:13px;height:13px"/> {{ $school->name ?? 'School Campus' }}
            &nbsp;|&nbsp; {{ now()->timezone('Asia/Kolkata')->format('g:i A') }}
            &nbsp;|&nbsp; {{ now()->timezone('Asia/Kolkata')->format('l, M j, Y') }}
        </p>
    </div>
    <div class="heading-actions">
        <div class="school-updates-pill">
            <span class="badge amber" style="font-size:9.5px">UPDATES</span>
            <span>{{ $officialNotices->first()->name ?? 'All campus systems online' }}</span>
        </div>
    </div>
</div>

{{-- Role-Filtered KPI Cards --}}
@php $du = auth()->user(); @endphp
<section class="school-kpi-row" aria-label="School metrics">
    @if($du->hasPermission('module.students'))
    <a class="skpi-card" style="background:#1e293b" href="{{ route('erp.index', 'students') }}">
        <div class="skpi-top"><span>STUDENTS (THIS SESSION)</span><x-erp-icon name="users"/></div>
        <strong>{{ number_format($studentsCount) }}</strong>
    </a>
    @endif
    @if($du->hasPermission('module.staff'))
    <a class="skpi-card" style="background:#337d85" href="{{ route('erp.index', 'staff') }}">
        <div class="skpi-top"><span>TOTAL STAFF</span><x-erp-icon name="user"/></div>
        <strong>{{ number_format($staffCount) }}</strong>
    </a>
    @endif
    @if($du->hasPermission('module.attendance'))
    <a class="skpi-card" style="background:#f7b97e;color:#1e293b" href="{{ route('erp.index', 'attendance') }}">
        <div class="skpi-top"><span>ATTENDANCE</span><x-erp-icon name="check"/></div>
        <strong style="font-size:{{ $attTotal > 0 ? '22px' : '15px' }}">{{ $attTotal > 0 ? "{$attPresent} / {$attTotal}" : 'Not marked yet' }}</strong>
    </a>
    @endif
    @if($du->hasPermission('module.fees'))
    <a class="skpi-card" style="background:#d96b6b" href="{{ route('suite.fees.workspace') }}">
        <div class="skpi-top"><span>COLLECTED</span><x-erp-icon name="wallet"/></div>
        <strong>₹{{ number_format($collectedFees, 0) }}</strong>
    </a>
    <a class="skpi-card" style="background:#7f1d1d" href="{{ route('suite.fees.workspace', ['tab' => 'collect']) }}">
        <div class="skpi-top"><span>FEES DUE (ALL YEARS)</span><span class="skpi-crit">CRITICAL</span></div>
        <strong>₹{{ number_format($dueFees, 0) }}</strong>
    </a>
    @endif
    @if($du->hasPermission('module.accounts_ledger'))
    <a class="skpi-card" style="background:#4c1d95" href="{{ route('erp.index', 'accounts_ledger') }}">
        <div class="skpi-top"><span>INCOME</span><x-erp-icon name="chart"/></div>
        <strong>₹{{ number_format($incomeTotal, 0) }}</strong>
    </a>
    @endif
    @if($du->hasPermission('module.ptm_meetings'))
    <a class="skpi-card" style="background:#a1825a" href="{{ route('erp.index', 'ptm_meetings') }}">
        <div class="skpi-top"><span>PTM / LEAVES</span><x-erp-icon name="calendar"/></div>
        <strong>{{ number_format($leavesCount) }}</strong>
    </a>
    @endif
    @if($du->hasPermission('module.classes') || $du->hasPermission('module.students'))
    <div class="skpi-card" style="background:#115e59">
        <div class="skpi-top"><span>CAPACITY</span><x-erp-icon name="school"/></div>
        <strong>{{ $capacityPct }}%</strong>
    </div>
    @endif
</section>

{{-- Main 2-Column Workspace + Right Sidebar --}}
<div class="school-main-grid">
    <div style="display:grid;gap:16px;align-content:start">
        @if($du->hasPermission('module.accounts_ledger') || $du->hasPermission('reports.fee-collections') || $du->hasPermission('records.write'))
        <div class="grid-2" style="gap:16px;align-items:stretch">
            @if($du->hasPermission('module.accounts_ledger') || $du->hasPermission('reports.fee-collections'))
            {{-- Financial Performance (Last 15 Days) --}}
            <section class="card">
                <header class="card-header" style="min-height:54px">
                    <div style="display:flex;align-items:center;gap:8px">
                        <x-erp-icon name="chart" style="color:#4f46e5;width:16px;height:16px"/>
                        <h2 style="font-size:14px">Financial Performance <small style="font-weight:400;color:var(--muted)">(Last 15 Days)</small></h2>
                    </div>
                </header>
                <div class="card-body">
                    <svg viewBox="0 0 530 175" style="width:100%;height:190px;display:block">
                        <line x1="24" y1="30" x2="500" y2="30" stroke="#e2e8f0" stroke-dasharray="3 3"/>
                        <line x1="24" y1="70" x2="500" y2="70" stroke="#e2e8f0" stroke-dasharray="3 3"/>
                        <line x1="24" y1="110" x2="500" y2="110" stroke="#e2e8f0" stroke-dasharray="3 3"/>
                        <line x1="24" y1="148" x2="500" y2="148" stroke="#cbd5e1"/>
                        <polygon points="{{ $finArea }}" fill="rgba(79,70,229,0.14)"/>
                        <polyline points="{{ $finLine }}" fill="none" stroke="#4f46e5" stroke-width="2.4" stroke-linejoin="round"/>
                        @foreach($financialSeries as $idx => $pt)
                            @php $cx = 24 + ($idx * 34); $cy = 148 - round(($pt['value'] / $maxFin) * 124); @endphp
                            <circle cx="{{ $cx }}" cy="{{ $cy }}" r="3" fill="#fff" stroke="#4f46e5" stroke-width="1.8"/>
                            @if($idx % 3 === 0)
                                <text x="{{ $cx }}" y="166" font-size="9" fill="#64748b" text-anchor="middle">{{ $pt['label'] }}</text>
                            @endif
                        @endforeach
                    </svg>
                </div>
            </section>
            @endif

            @if($du->hasPermission('records.write'))
            {{-- Live Protocol --}}
            <section class="card">
                <header class="card-header" style="min-height:54px">
                    <div style="display:flex;align-items:center;gap:8px">
                        <x-erp-icon name="activity" style="color:#e11d48;width:16px;height:16px"/>
                        <h2 style="font-size:14px">Live Protocol</h2>
                    </div>
                    <span class="badge rose">LIVE</span>
                </header>
                <div class="card-body" style="padding:10px 14px;max-height:220px;overflow:auto">
                    @forelse($liveProtocol as $ev)
                        <div style="display:flex;gap:10px;padding:7px 0;border-bottom:1px solid #f1f5f9;font-size:12px">
                            <span style="color:var(--muted);font-family:Consolas,monospace;font-size:11px;white-space:nowrap">{{ \Illuminate\Support\Carbon::parse($ev->created_at)->timezone('Asia/Kolkata')->format('H:i:s') }}</span>
                            <span style="color:var(--ink)">{{ $ev->event }} <small style="color:var(--muted)">— {{ $ev->actor }}</small></span>
                        </div>
                    @empty
                        <p class="empty">No live events recorded yet.</p>
                    @endforelse
                </div>
            </section>
            @endif
        </div>
        @endif

        {{-- Quick Actions --}}
        <section class="card">
            <header class="card-header" style="min-height:56px">
                <div style="display:flex;align-items:center;gap:8px">
                    <x-erp-icon name="grid" style="color:#f59e0b;width:17px;height:17px"/>
                    <h2>Quick Actions</h2>
                </div>
                <div class="row-actions">
                    <input type="search" id="school-qa-search" placeholder="Find an app... (e.g. Fees)" style="min-height:34px;border:1px solid #cbd8e1;border-radius:999px;padding:5px 14px;font-size:12px;width:210px">
                    <a href="{{ route('suite.navigator') }}" class="button secondary" style="min-height:34px;font-size:12px">View All</a>
                </div>
            </header>
            <div class="card-body">
                <div class="qa-grid" id="school-qa-grid">
                    @forelse($quickActions as [$qaLabel, $qaIcon, $qaColor, $qaPerm, $qaUrl])
                        <a href="{{ $qaUrl }}" class="qa-tile" style="background:{{ $qaColor }}" data-qa-label="{{ strtolower($qaLabel) }}">
                            <x-erp-icon :name="$qaIcon" style="width:16px;height:16px"/>
                            <span>{{ $qaLabel }}</span>
                        </a>
                    @empty
                        <p class="empty">No quick actions available for your role.</p>
                    @endforelse
                </div>
            </div>
        </section>
    </div>

    {{-- Right Sidebar: Upcoming Events, Birthdays, Official Notices --}}
    <aside style="display:grid;gap:16px;align-content:start">
        <section class="card">
            <header class="card-header" style="min-height:50px">
                <div style="display:flex;align-items:center;gap:8px"><x-erp-icon name="calendar" style="color:#16a34a;width:16px;height:16px"/><h2 style="font-size:14px">Upcoming Events</h2></div>
            </header>
            <div class="card-body" style="display:grid;gap:8px">
                @forelse($upcomingEvents as $ev)
                    <div style="display:flex;align-items:center;gap:10px;font-size:12.5px">
                        <span style="width:9px;height:9px;border-radius:50%;border:2px solid #16a34a;flex:none"></span>
                        <div><strong>{{ $ev->name }}</strong><small style="display:block;color:var(--muted)">{{ \Illuminate\Support\Carbon::parse($ev->day)->format('M d, Y') }}</small></div>
                    </div>
                @empty
                    <p style="font-size:12px;color:var(--muted);margin:0">No upcoming events scheduled.</p>
                @endforelse
            </div>
        </section>

        <section class="card">
            <header class="card-header" style="min-height:50px">
                <div style="display:flex;align-items:center;gap:8px"><x-erp-icon name="badge" style="color:#e11d48;width:16px;height:16px"/><h2 style="font-size:14px">Birthdays</h2></div>
            </header>
            <div class="card-body">
                @if(!($dobAvailable ?? false))
                    <p style="font-size:12px;color:var(--muted);margin:0;text-align:center">Student dates of birth are not recorded yet.</p>
                @elseif($birthdays->isEmpty())
                    <p style="font-size:12px;color:var(--muted);margin:0;text-align:center">No birthdays this week.</p>
                @else
                    <div style="display:grid;gap:6px;font-size:12px">
                        @foreach($birthdays as $b)
                            <div style="display:flex;justify-content:space-between"><strong>{{ $b->name }}</strong><small style="color:var(--muted)">Adm #{{ $b->admission }}</small></div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <section class="card">
            <header class="card-header" style="min-height:50px">
                <div style="display:flex;align-items:center;gap:8px"><x-erp-icon name="bell" style="color:#f59e0b;width:16px;height:16px"/><h2 style="font-size:14px">Official Notices</h2></div>
            </header>
            <div class="card-body" style="display:grid;gap:10px">
                @forelse($officialNotices as $not)
                    <div style="padding:10px 12px;border:1px solid var(--line);border-radius:9px;background:#f8fafc">
                        <div style="display:flex;justify-content:space-between;gap:8px;align-items:baseline">
                            <strong style="font-size:12.5px">{{ $not->name }}</strong>
                            <small style="color:var(--muted);font-size:10.5px;white-space:nowrap">{{ $not->day ? \Illuminate\Support\Carbon::parse($not->day)->format('M d') : '' }}</small>
                        </div>
                        <small style="display:block;color:var(--muted);margin-top:3px;font-size:11.5px">{{ Str::limit($not->body ?? '', 70) }}</small>
                    </div>
                @empty
                    <p style="font-size:12px;color:var(--muted);margin:0">No official notices posted.</p>
                @endforelse
            </div>
        </section>
    </aside>
</div>

<style>
.school-updates-pill{display:inline-flex;align-items:center;gap:8px;background:#fff;border:1px solid var(--line);border-radius:10px;padding:7px 12px;font-size:12px;color:var(--ink)}
.school-kpi-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:10px;margin-bottom:16px}
.skpi-card{border-radius:11px;padding:12px 13px;color:#fff;display:flex;flex-direction:column;justify-content:space-between;min-height:84px;box-shadow:0 4px 12px rgba(15,23,42,.08);transition:transform .12s}
.skpi-card:hover{transform:translateY(-2px)}
.skpi-top{display:flex;justify-content:space-between;align-items:flex-start;gap:4px;font-size:9.5px;font-weight:800;letter-spacing:.04em;opacity:.92}
.skpi-top .icon{width:15px;height:15px;flex:none}
.skpi-card strong{font-size:20px;font-weight:800;letter-spacing:-.02em;margin-top:8px}
.skpi-crit{background:#ef4444;color:#fff;font-size:8px;padding:2px 5px;border-radius:999px}
.school-main-grid{display:grid;grid-template-columns:minmax(0,1.95fr) minmax(270px,0.75fr);gap:16px;align-items:start}
.qa-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:9px}
.qa-tile{display:flex;align-items:center;gap:9px;padding:11px 13px;border-radius:10px;color:#fff;font-size:12px;font-weight:700;box-shadow:0 3px 10px rgba(15,23,42,.10);transition:transform .12s,filter .12s}
.qa-tile:hover{transform:translateY(-1px);filter:brightness(1.06)}
@media(max-width:1280px){.school-kpi-row{grid-template-columns:repeat(4,minmax(0,1fr))}}
@media(max-width:980px){.school-main-grid{grid-template-columns:1fr}.qa-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:560px){.school-kpi-row{grid-template-columns:repeat(2,minmax(0,1fr))}.qa-grid{grid-template-columns:1fr}}
</style>

<script>
document.getElementById('school-qa-search')?.addEventListener('input', (e) => {
    const q = e.target.value.trim().toLowerCase();
    document.querySelectorAll('#school-qa-grid .qa-tile').forEach(tile => {
        tile.hidden = q !== '' && !tile.dataset.qaLabel.includes(q);
    });
});
</script>
@endsection
