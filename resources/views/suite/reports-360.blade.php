@extends('erp.layout')
@section('title', '360° Reports Suite')
@section('content')
<div class="page-heading">
    <div>
        <div class="eyebrow">Analytics &amp; Saved Views</div>
        <h1>360° Reports Suite</h1>
        <p>Unified Fees 360, Attendance 360, Transport 360, Staff 360 &amp; Marksheet Register.</p>
    </div>
    <div class="heading-actions">
        <a class="button secondary" href="{{ route('suite.reports-360', array_filter(['tab' => $tab, 'view' => $activeViewId ?? null, 'export' => 'csv'] + ($filters ?? []))) }}"><x-erp-icon name="download" style="width:15px;height:15px"/> Export CSV</a>
    </div>
</div>

<div class="subnav-pills">
    @foreach($allowedTabs as $k => $lbl)
        <a class="subnav-pill {{ $tab === $k ? 'active' : '' }}" href="{{ route('suite.reports-360', ['tab' => $k]) }}">{{ $lbl }}</a>
    @endforeach
</div>

@if($tab === 'fees')
    @php
        $r360Paid = $fees->where('status', 'Paid')->sum(fn ($f) => (float) ($f->paid_amount ?? $f->net_amount ?? $f->amount));
        $r360Pending = $fees->where('status', 'Pending')->sum(fn ($f) => (float) ($f->net_amount ?? $f->amount));
    @endphp
    <div class="insights-grid" style="margin-bottom:14px">
        <div class="card card-body"><small style="color:var(--muted);font-weight:700">MATCHING FEE ITEMS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($fees->count()) }}</strong></div>
        <div class="card card-body"><small style="color:#059669;font-weight:700">COLLECTED (NET)</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">₹{{ number_format($r360Paid, 2) }}</strong></div>
        <div class="card card-body"><small style="color:#dc2626;font-weight:700">PENDING (NET)</small><strong style="font-size:20px;color:#dc2626;margin-top:4px;display:block">₹{{ number_format($r360Pending, 2) }}</strong></div>
    </div>
@elseif($tab === 'attendance')
    <div class="insights-grid" style="margin-bottom:14px">
        <div class="card card-body"><small style="color:var(--muted);font-weight:700">ATTENDANCE LOGS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($attendance->count()) }}</strong></div>
        <div class="card card-body"><small style="color:#059669;font-weight:700">PRESENT</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($attendance->where('status', 'Present')->count()) }}</strong></div>
        <div class="card card-body"><small style="color:#dc2626;font-weight:700">ABSENT</small><strong style="font-size:20px;color:#dc2626;margin-top:4px;display:block">{{ number_format($attendance->where('status', 'Absent')->count()) }}</strong></div>
    </div>
@elseif($tab === 'transport')
    <div class="insights-grid" style="margin-bottom:14px">
        <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL ROUTES</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($transport->count()) }}</strong></div>
        <div class="card card-body"><small style="color:#4f46e5;font-weight:700">VEHICLES</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($transport->pluck('vehicle')->filter()->unique()->count()) }}</strong></div>
        <div class="card card-body"><small style="color:#0891b2;font-weight:700">DRIVERS</small><strong style="font-size:20px;color:#0891b2;margin-top:4px;display:block">{{ number_format($transport->pluck('driver')->filter()->unique()->count()) }}</strong></div>
    </div>
@elseif($tab === 'staff')
    <div class="insights-grid" style="margin-bottom:14px">
        <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL STAFF</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($staff->count()) }}</strong></div>
        <div class="card card-body"><small style="color:#4f46e5;font-weight:700">TEACHERS</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($staff->where('position', 'Teacher')->count()) }}</strong></div>
        <div class="card card-body"><small style="color:#059669;font-weight:700">ADMIN &amp; SUPPORT</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($staff->where('position', '!=', 'Teacher')->count()) }}</strong></div>
    </div>
@elseif($tab === 'marksheet')
    @php
        $mkPcts = $marksheet->map(fn ($m) => $m->maximum ? round(($m->marks / $m->maximum) * 100, 1) : 0);
    @endphp
    <div class="insights-grid" style="margin-bottom:14px">
        <div class="card card-body"><small style="color:var(--muted);font-weight:700">RESULTS COUNT</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($marksheet->count()) }}</strong></div>
        <div class="card card-body"><small style="color:#4f46e5;font-weight:700">AVERAGE SCORE</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ $mkPcts->isNotEmpty() ? round($mkPcts->avg(), 1) : 0 }}%</strong></div>
        <div class="card card-body"><small style="color:#059669;font-weight:700">TOP SCORE</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ $mkPcts->isNotEmpty() ? $mkPcts->max() : 0 }}%</strong></div>
    </div>
@endif

<section class="card card-body" style="margin-bottom:14px">
    <div style="display:flex;justify-content:space-between;align-items:end;gap:12px;flex-wrap:wrap">
        <form method="get" action="{{ route('suite.reports-360') }}" style="display:flex;gap:8px;align-items:end;flex-wrap:wrap">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <label style="font-size:11px;font-weight:700">Search<input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Student, fee, exam..."></label>
            <label style="font-size:11px;font-weight:700">Status
                <select name="status">
                    <option value="">All</option>
                    @foreach(\App\Support\ReportViewHelper::ALLOWED_STATUSES as $st)
                        <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ $st }}</option>
                    @endforeach
                </select>
            </label>
            <label style="font-size:11px;font-weight:700">From<input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
            <label style="font-size:11px;font-weight:700">To<input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
            <button type="submit" class="button secondary">Apply</button>
            @if(!empty($filters) || !empty($activeViewId))
                <a class="text-link" href="{{ route('suite.reports-360', ['tab' => $tab]) }}">Reset</a>
            @endif
        </form>

        <form method="post" action="{{ route('suite.reports-360.save-view') }}" style="display:flex;gap:8px;align-items:end">
            @csrf
            <input type="hidden" name="report_tab" value="{{ $tab }}">
            <input type="hidden" name="filters_query" value="{{ http_build_query($filters ?? []) }}">
            <label style="font-size:11px;font-weight:700">Save View<input type="text" name="name" required placeholder="e.g. Pending Fees Q4"></label>
            <button type="submit" class="button primary">Save View</button>
        </form>
    </div>

    @if(!empty($savedViews) && $savedViews->isNotEmpty())
        <div style="margin-top:12px;padding-top:10px;border-top:1px solid var(--line);display:flex;align-items:center;gap:8px;flex-wrap:wrap">
            <small style="font-weight:700;color:var(--muted)">Saved Views:</small>
            @foreach($savedViews as $sv)
                <a href="{{ route('suite.reports-360', ['view' => $sv->id]) }}" class="badge {{ ($activeViewId ?? null) === (int) $sv->id ? 'cyan' : 'gray' }}">{{ $sv->name }}</a>
            @endforeach
        </div>
    @endif
</section>

<section class="card">
    <div class="table-wrap">
        @if($tab === 'fees')
            <table><thead><tr><th>School</th><th>Student</th><th>Fee</th><th>Due Date</th><th>Amount</th><th>Status</th></tr></thead><tbody>
                @forelse($fees as $f)
                    @php $effectiveAmt = $f->status === 'Paid' ? ($f->paid_amount ?? $f->net_amount ?? $f->amount) : ($f->net_amount ?? $f->amount); @endphp
                    <tr><td>{{ $f->school_name }}</td><td>{{ $f->student_name }}</td><td>{{ $f->name }}</td><td>{{ $f->day }}</td><td>₹{{ number_format((float) $effectiveAmt, 2) }}</td><td><span class="status {{ strtolower($f->status) }}">{{ $f->status }}</span></td></tr>
                @empty<tr><td colspan="6" class="empty">No fee records.</td></tr>@endforelse
            </tbody></table>
        @elseif($tab === 'attendance')
            <table><thead><tr><th>Date</th><th>Student</th><th>Status</th></tr></thead><tbody>
                @forelse($attendance as $a)
                    <tr><td>{{ $a->day }}</td><td>{{ $a->student_name }}</td><td><span class="status {{ strtolower($a->status) }}">{{ $a->status }}</span></td></tr>
                @empty<tr><td colspan="3" class="empty">No attendance records.</td></tr>@endforelse
            </tbody></table>
        @elseif($tab === 'transport')
            <table><thead><tr><th>School</th><th>Route</th><th>Vehicle</th><th>Driver</th></tr></thead><tbody>
                @forelse($transport as $t)
                    <tr><td>{{ $t->school_name }}</td><td><strong>{{ $t->name }}</strong></td><td>{{ $t->vehicle }}</td><td>{{ $t->driver }}</td></tr>
                @empty<tr><td colspan="4" class="empty">No transport routes.</td></tr>@endforelse
            </tbody></table>
        @elseif($tab === 'staff')
            <table><thead><tr><th>School</th><th>Name</th><th>Email</th><th>Position</th></tr></thead><tbody>
                @forelse($staff as $s)
                    <tr><td>{{ $s->school_name }}</td><td><strong>{{ $s->name }}</strong></td><td>{{ $s->email }}</td><td><span class="badge cyan">{{ $s->position }}</span></td></tr>
                @empty<tr><td colspan="4" class="empty">No staff records.</td></tr>@endforelse
            </tbody></table>
        @else
            <table><thead><tr><th>Student</th><th>Exam</th><th>Marks</th><th>Max</th><th>%</th></tr></thead><tbody>
                @forelse($marksheet as $m)
                    <tr><td><strong>{{ $m->student_name }}</strong></td><td>{{ $m->exam_name }}</td><td><strong>{{ $m->marks }}</strong></td><td>{{ $m->maximum }}</td><td>{{ $m->maximum ? round(($m->marks/$m->maximum)*100) : 0 }}%</td></tr>
                @empty<tr><td colspan="5" class="empty">No marksheet records.</td></tr>@endforelse
            </tbody></table>
        @endif
    </div>
</section>
@endsection
