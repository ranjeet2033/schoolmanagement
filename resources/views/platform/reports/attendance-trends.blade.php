@extends('erp.layout')
@section('title', 'Global Attendance Trends')
@section('content')
@php
    $maxAtt = max(1, collect($trendSeries)->max('value'));
    $pts = [];
    foreach ($trendSeries as $i => $pt) {
        $x = 20 + ($i * 20);
        $y = 110 - round(($pt['value'] / $maxAtt) * 90);
        $pts[] = "{$x},{$y}";
    }
    $totalActiveStudents = $breakdown->sum('total_students');
    $totalPresentStudents = $breakdown->sum('present_students');
    $overallPct = $totalActiveStudents > 0 ? round(($totalPresentStudents / $totalActiveStudents) * 100, 1) : 0;
@endphp

<div class="page-heading">
    <div>
        <div class="eyebrow">Reports</div>
        <h1>Global Attendance Trends</h1>
        <p>30-day student presence trend and per-school audit breakdown.</p>
    </div>
    <div class="heading-actions">
        <a href="{{ route('platform.reports.attendance-trends', ['export' => 'csv'] + request()->query()) }}" class="button" style="background:#16a34a;color:#fff"><x-erp-icon name="download"/> Export to CSV</a>
    </div>
</div>

<div class="grid-3" style="margin-bottom:16px">
    <div class="kpi-solid" style="background:#0891b2"><small>Institutions Audited</small><strong>{{ number_format($breakdown->count()) }}</strong></div>
    <div class="kpi-solid green"><small>Present on {{ \Illuminate\Support\Carbon::parse($auditDate)->format('M d, Y') }}</small><strong>{{ number_format($totalPresentStudents) }} / {{ number_format($totalActiveStudents) }}</strong></div>
    <div class="kpi-solid" style="background:#4f46e5"><small>Overall Presence Rate</small><strong>{{ $overallPct }}%</strong></div>
</div>

<section class="card" style="margin-bottom:16px">
    <header class="card-header"><div><h2>30-Day Active Student Presence (Ending {{ \Illuminate\Support\Carbon::parse($auditDate)->format('M d, Y') }})</h2></div></header>
    <div class="card-body">
        <svg viewBox="0 0 640 130" style="width:100%;height:170px">
            <line x1="20" y1="110" x2="620" y2="110" stroke="#e2e8f0" stroke-width="1"/>
            <polyline fill="none" stroke="#0891b2" stroke-width="2.5" points="{{ implode(' ', $pts) }}"/>
            @foreach($trendSeries as $i => $pt)
                @php $x = 20 + ($i * 20); $y = 110 - round(($pt['value'] / $maxAtt) * 90); @endphp
                <circle cx="{{ $x }}" cy="{{ $y }}" r="3" fill="#0891b2"/>
                @if($i % 5 === 0)
                    <text x="{{ $x }}" y="125" text-anchor="middle" font-size="9" fill="#64748b">{{ $pt['label'] }}</text>
                @endif
            @endforeach
        </svg>

        <form method="get" action="{{ route('platform.reports.attendance-trends') }}" class="row-actions" style="margin-top:12px">
            @if(isset($schools) && $schools->count() > 1)
                <select name="school_id" style="border:1px solid var(--line);border-radius:7px;padding:6px 10px">
                    <option value="">All Schools</option>
                    @foreach($schools as $s)
                        <option value="{{ $s->id }}" @selected(request('school_id')==$s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
            @endif
            <strong style="font-size:12px;color:var(--muted)">AUDIT DATE:</strong>
            <input type="date" name="date" value="{{ $auditDate }}" style="border:1px solid var(--line);border-radius:7px;padding:6px 10px">
            <button type="submit" class="button btn-orange" style="min-height:34px">Load Stats</button>
            <a href="{{ route('platform.reports.attendance-trends') }}" class="button secondary" style="min-height:34px">Reset</a>
        </form>
    </div>
</section>

<section class="card">
    <header class="card-header"><div><h2>Institution Performance Breakdown: {{ \Illuminate\Support\Carbon::parse($auditDate)->format('M d, Y') }}</h2></div></header>
    <div class="table-wrap">
        <table>
            <thead class="dark"><tr><th>#</th><th>School Name</th><th>Students (Present/Total)</th><th>Staff</th><th>Total Presence</th><th>Health Status</th></tr></thead>
            <tbody>
                @forelse($breakdown as $idx => $b)
                    @php
                        $pct = $b->total_students ? min(100, round(($b->present_students / $b->total_students) * 100, 1)) : 0;
                    @endphp
                    <tr>
                        <td>{{ $idx + 1 }}.</td>
                        <td><strong>{{ $b->name }}</strong></td>
                        <td><strong>{{ $b->present_students }}</strong> / {{ $b->total_students }}</td>
                        <td>{{ $b->staff_count }}</td>
                        <td style="min-width:120px">
                            <div class="progress-track" style="margin:0 0 3px"><div class="progress-fill" style="width:{{ $pct }}%"></div></div>
                            <small>{{ $pct }}%</small>
                        </td>
                        <td>
                            @if($b->total_students === 0)
                                <span class="badge gray">NO ACTIVE USERS</span>
                            @elseif(($b->marked_students ?? 0) === 0)
                                <span class="badge amber">NOT MARKED</span>
                            @elseif($pct < 50)
                                <span class="badge rose">CRITICAL ABSENTEEISM (&gt;50%)</span>
                            @else
                                <span class="badge green">HEALTHY</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">No schools found for attendance audit.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
