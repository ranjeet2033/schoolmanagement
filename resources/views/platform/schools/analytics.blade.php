@extends('erp.layout')
@section('title', 'Analytics · '.$school->name)
@section('content')
@php
    $limit = $plan?->student_limit ?: 500;
    $limitPct = min(100, round(($studentsCount / $limit) * 100));
    $totalInvoiced = $feesCollected + $feesDue;
    $paidPct = $totalInvoiced ? round(($feesCollected / $totalInvoiced) * 100) : 0;
    $maxAdm = max(1, collect($admissionsSeries)->max('value'));
    $admPoints = [];
    foreach ($admissionsSeries as $i => $pt) {
        $x = 18 + ($i * 26);
        $y = 95 - round(($pt['value'] / $maxAdm) * 75);
        $admPoints[] = "{$x},{$y}";
    }
    $firstDayOfWeek = (int) $monthStart->dayOfWeek;
    $daysInMonth = (int) $monthStart->daysInMonth;
@endphp

<div class="page-heading">
    <div>
        <h1>Analytics for: {{ $school->name }}</h1>
        <p>{{ $school->city }} · {{ $school->email }}</p>
    </div>
    <div class="heading-actions no-print">
        <button type="button" class="button" style="background:#dc2626;color:#fff" onclick="window.print()"><x-erp-icon name="file"/> Export PDF</button>
        <a class="button" style="background:#16a34a;color:#fff" href="{{ route('erp.export', ['module' => 'students', 'school' => $school->id]) }}"><x-erp-icon name="download"/> Export Excel</a>
        <a class="button secondary" href="{{ route('platform.schools') }}">← Back to Schools</a>
    </div>
</div>

<div class="grid-4">
    <div class="kpi-solid blue"><small>Total Students</small><strong>{{ number_format($studentsCount) }}</strong></div>
    <div class="kpi-solid teal"><small>Total Staff</small><strong>{{ number_format($staffCount) }}</strong></div>
    <div class="kpi-solid green"><small>Total Fees Collected</small><strong>₹{{ number_format($feesCollected, 0) }}</strong></div>
    <div class="kpi-solid rose"><small>Fee Due</small><strong>₹{{ number_format($feesDue, 0) }}</strong></div>
</div>

<div class="grid-3">
    <section class="card">
        <header class="card-header"><div><h2>Subscription &amp; Limits</h2></div></header>
        <div class="card-body">
            <p style="font-size:15px">Current Plan: <strong style="color:#0284c7">{{ $plan?->name ?? 'Trial Plan' }}</strong></p>
            <small style="color:var(--muted)">Subscription ends on: <strong>{{ $school->subscription_ends_at ? \Illuminate\Support\Carbon::parse($school->subscription_ends_at)->format('d F, Y') : 'N/A' }}</strong></small>
            <div style="margin-top:16px">
                <strong style="font-size:13px">Student Limit</strong>
                <div style="font-size:12px;color:var(--muted);margin-top:4px">{{ number_format($studentsCount) }} out of {{ number_format($limit) }} students used.</div>
                <div class="progress-track"><div class="progress-fill" style="width:{{ $limitPct }}%;background:#16a34a"></div></div>
            </div>
            <a href="{{ route('platform.schools.edit', $school->id) }}" class="button" style="background:#ea580c;color:#fff;margin-top:10px">Manage Subscription</a>
        </div>
    </section>

    <section class="card">
        <header class="card-header"><div><h2>New Student Admissions (Last 12 Months)</h2></div></header>
        <div class="card-body">
            <svg viewBox="0 0 330 115" style="width:100%;height:140px">
                <line x1="15" y1="95" x2="320" y2="95" stroke="#e2e8f0" stroke-width="1"/>
                <polyline fill="none" stroke="#38bdf8" stroke-width="2.5" points="{{ implode(' ', $admPoints) }}"/>
                @foreach($admissionsSeries as $i => $pt)
                    @php $x = 18 + ($i * 26); $y = 95 - round(($pt['value'] / $maxAdm) * 75); @endphp
                    <circle cx="{{ $x }}" cy="{{ $y }}" r="3" fill="#0284c7"/>
                    @if($i % 2 === 0)
                        <text x="{{ $x }}" y="110" text-anchor="middle" font-size="8" fill="#64748b">{{ $pt['label'] }}</text>
                    @endif
                @endforeach
            </svg>
        </div>
    </section>

    <section class="card">
        <header class="card-header"><div><h2>Avg Attendance (30 Days)</h2></div></header>
        <div class="card-body" style="text-align:center;padding-top:28px">
            <strong style="font-size:40px;color:#6366f1;display:block">{{ $attPercent }}%</strong>
            <small style="color:var(--muted)">Present: {{ $attPresent }} / {{ $attTotal }}</small>
        </div>
    </section>
</div>

<div class="grid-3">
    <section class="card">
        <header class="card-header"><div><h2>Module Setup Status</h2></div></header>
        <div class="card-body">
            @foreach($setupStatus as $label => $done)
                <div class="legend-item" style="padding:8px 0;border-bottom:1px solid var(--line)">
                    <span>{{ $label }}</span>
                    <span class="badge {{ $done ? 'green' : 'amber' }}">{{ $done ? '✓ Configured' : 'Pending' }}</span>
                </div>
            @endforeach
        </div>
    </section>

    <section class="card">
        <header class="card-header"><div><h2>Financial Health (Paid vs Due)</h2></div></header>
        <div class="card-body">
            <div class="donut-wrap" style="justify-content:center">
                <div class="donut" style="background:conic-gradient(#16a34a {{ $paidPct }}%, #e11d48 0)">
                    <div class="donut-inner"><strong>{{ $paidPct }}%</strong><small>Collected</small></div>
                </div>
                <div class="legend-list">
                    <div class="legend-item"><span><span class="legend-dot" style="background:#16a34a"></span>Collected</span><strong>₹{{ number_format($feesCollected, 0) }}</strong></div>
                    <div class="legend-item"><span><span class="legend-dot" style="background:#e11d48"></span>Due</span><strong>₹{{ number_format($feesDue, 0) }}</strong></div>
                    <div class="legend-item"><span>Total Invoiced</span><strong>₹{{ number_format($totalInvoiced, 0) }}</strong></div>
                </div>
            </div>
        </div>
    </section>

    <section class="card">
        <header class="card-header"><div><h2>User &amp; Staff Breakdown</h2></div></header>
        <div class="card-body">
            <div class="legend-list">
                <div class="legend-item"><span>Students</span><strong>{{ $studentsCount }}</strong></div>
                @forelse($staffBreakdown as $pos => $cnt)
                    <div class="legend-item"><span>{{ $pos }}</span><strong>{{ $cnt }}</strong></div>
                @empty
                    <div class="legend-item"><span style="color:var(--muted)">No staff recorded</span><strong>0</strong></div>
                @endforelse
            </div>
        </div>
    </section>
</div>

<section class="card">
    <header class="card-header" style="background:#0284c7;color:#fff">
        <div><h2 style="color:#fff">School Calendar — {{ $monthStart->format('F Y') }}</h2></div>
    </header>
    <div class="calendar-grid">
        @foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $dow)
            <div class="calendar-head">{{ $dow }}</div>
        @endforeach
        @for($i = 0; $i < $firstDayOfWeek; $i++)
            <div class="calendar-cell muted"></div>
        @endfor
        @for($d = 1; $d <= $daysInMonth; $d++)
            @php
                $dateStr = $monthStart->copy()->day($d)->toDateString();
                $isToday = $dateStr === now()->toDateString();
                $events = $calendarEvents[$dateStr] ?? [];
            @endphp
            <div class="calendar-cell {{ $isToday ? 'today' : '' }}">
                <strong>{{ $d }}</strong>
                @foreach($events as $ev)
                    <div class="cal-event {{ $ev['type'] }}" title="{{ $ev['title'] }}">{{ $ev['title'] }}</div>
                @endforeach
            </div>
        @endfor
    </div>
</section>
@endsection
