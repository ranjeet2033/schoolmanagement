@extends('erp.layout')
@section('title', 'Student Profile · '.$student->name)
@section('content')
<div class="page-heading">
    <div>
        <h1>Student Profile</h1>
        <p>{{ $student->school_name ?? 'Campus' }} · Admission <strong>{{ $student->admission }}</strong></p>
    </div>
    <div class="heading-actions">
        <a href="{{ route('erp.index', 'students') }}" class="button secondary">← Back to Students</a>
    </div>
</div>

{{-- Top Colorful KPI Cards --}}
@if($canFees || $canResults)
<div class="sp-kpi-grid">
    @if($canFees)
    <div class="sp-kpi" style="background:linear-gradient(135deg,#2563eb,#1d4ed8)">
        <strong>₹{{ number_format($totalFees, 0) }}</strong>
        <span>TOTAL FEES</span>
    </div>
    <div class="sp-kpi" style="background:linear-gradient(135deg,#10b981,#059669)">
        <strong>₹{{ number_format($paidFees, 0) }}</strong>
        <span>AMOUNT PAID</span>
    </div>
    <div class="sp-kpi" style="background:linear-gradient(135deg,#ef4444,#dc2626)">
        <strong>₹{{ number_format($dueFees, 0) }}</strong>
        <span>BALANCE DUE</span>
    </div>
    @endif
    @if($canResults)
    <div class="sp-kpi" style="background:linear-gradient(135deg,#f59e0b,#d97706)">
        <strong>{{ $avgPct }}%</strong>
        <span>EXAM AVERAGE</span>
    </div>
    @endif
</div>
@endif

<div class="sp-layout">
    {{-- Left Student Card --}}
    <aside class="card" style="overflow:hidden">
        <div style="background:linear-gradient(135deg,#1e293b,#0f172a);color:#fff;padding:24px 18px;text-align:center">
            <div style="width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,#fb7185,#e11d48);color:#fff;font-size:28px;font-weight:800;display:grid;place-items:center;margin:0 auto 12px;border:3px solid rgba(255,255,255,.25)">
                {{ mb_strtoupper(mb_substr($student->name, 0, 1)) }}
            </div>
            <h2 style="margin:0;color:#fff;font-size:17px">{{ $student->name }}</h2>
            <span class="badge amber" style="margin-top:8px;display:inline-block">{{ $student->class_name ?? 'Unassigned' }} · {{ $student->status }}</span>
        </div>

        <div class="card-body" style="display:grid;gap:14px">
            {{-- Payment Overview Donut --}}
            @if($canFees)
            <div style="text-align:center;padding-bottom:12px;border-bottom:1px solid var(--line)">
                <div class="ring" style="--percent:{{ $paidPct }}%;width:94px;height:94px;margin:0 auto 8px">
                    <span style="width:74px;height:74px"><strong style="font-size:18px">{{ $paidPct }}%</strong><small style="font-size:9px;color:var(--muted)">FEES PAID</small></span>
                </div>
                <strong style="font-size:11px;letter-spacing:.06em;color:var(--muted)">PAYMENT OVERVIEW</strong>
            </div>
            @endif

            <div class="legend-list" style="font-size:12px">
                <div class="legend-item"><span>Admission</span><strong>{{ $student->admission }}</strong></div>
                <div class="legend-item"><span>Class</span><strong>{{ $student->class_name ?? 'N/A' }}</strong></div>
                <div class="legend-item"><span>Guardian</span><strong>{{ $student->guardian }}</strong></div>
                <div class="legend-item"><span>Phone</span><strong>{{ $student->phone }}</strong></div>
                <div class="legend-item"><span>Status</span><span class="status {{ strtolower($student->status) }}">{{ $student->status }}</span></div>
            </div>

            <div style="display:grid;gap:8px;padding-top:6px">
                @if(auth()->user()->hasPermission('records.write'))
                    <a href="{{ route('erp.index', ['module' => 'students', 'edit' => $student->id]) }}#record-form" class="button btn-orange" style="width:100%"><x-erp-icon name="edit"/> Edit Profile</a>
                @endif
                <button type="button" onclick="window.print()" class="button secondary" style="width:100%"><x-erp-icon name="file"/> Print Profile</button>
                @if(auth()->user()->hasPermission('module.results'))
                    <a href="{{ route('suite.hpc', ['student_id' => $student->id]) }}" class="button secondary" style="width:100%"><x-erp-icon name="badge"/> Holistic Progress Card</a>
                @endif
                @if(auth()->user()->hasPermission('module.fees'))
                    <a href="{{ route('suite.fees.workspace', ['tab' => 'collect', 'student_id' => $student->id]) }}" class="button" style="background:#16a34a;color:#fff;width:100%"><x-erp-icon name="wallet"/> Collect Fees</a>
                @endif
            </div>

            <div style="border-top:1px solid var(--line);padding-top:10px;display:flex;justify-content:space-between;align-items:center;font-size:11px;color:var(--muted)">
                <span>VERIFICATION ID</span>
                <code style="background:#f1f5f9;padding:3px 8px;border-radius:5px;color:#0f172a;font-weight:700">{{ $student->admission }}</code>
            </div>
        </div>
    </aside>

    {{-- Right Tabbed Workspace --}}
    <div style="display:grid;gap:14px;align-content:start">
        <div class="card" style="padding:0 14px">
            <div class="tabs-bar" style="padding:0;border-bottom:0;overflow-x:auto">
                @foreach([
                    'profile' => 'Profile',
                    'fees' => 'Fees ('.$fees->count().')',
                    'exams' => 'Exams ('.$results->count().')',
                    'attendance' => 'Attendance',
                    'health' => 'Health ('.$healthRecords->count().')',
                    'library' => 'Library ('.$libraryIssues->count().')',
                    'hostel' => 'Hostel ('.$hostelAllocations->count().')',
                ] as $tk => $tl)
                    @if($tabPermissions[$tk] ?? false)
                        <a class="tab-link {{ $tab === $tk ? 'active' : '' }}" href="{{ route('suite.students.profile', ['id' => $student->id, 'tab' => $tk]) }}">{{ $tl }}</a>
                    @endif
                @endforeach
            </div>
        </div>

        @if($tab === 'fees')
            <section class="card">
                <header class="card-header">
                    <div><h2>Fee Ledger</h2></div>
                    @if(auth()->user()->hasPermission('module.fees'))
                        <a href="{{ route('suite.fees.workspace', ['tab' => 'collect', 'student_id' => $student->id]) }}" class="button btn-cyan">Open Fee Collection</a>
                    @endif
                </header>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Fee Head</th><th>Date</th><th>Amount</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse($fees as $f)
                                <tr>
                                    <td><strong>{{ $f->name }}</strong></td>
                                    <td>{{ \Illuminate\Support\Carbon::parse($f->day)->format('d M Y') }}</td>
                                    <td><strong>₹{{ number_format($f->amount, 2) }}</strong></td>
                                    <td><span class="badge {{ $f->status === 'Paid' ? 'green' : 'rose' }}">{{ $f->status }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="empty">No fees assigned.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        @elseif($tab === 'exams')
            <section class="card">
                <header class="card-header"><div><h2>Exam Results</h2></div></header>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Exam</th><th>Date</th><th>Marks</th><th>Max</th><th>Percentage</th></tr></thead>
                        <tbody>
                            @forelse($results as $r)
                                <tr>
                                    <td><strong>{{ $r->exam_name }}</strong></td>
                                    <td>{{ \Illuminate\Support\Carbon::parse($r->day)->format('d M Y') }}</td>
                                    <td><strong>{{ $r->marks }}</strong></td>
                                    <td>{{ $r->maximum }}</td>
                                    <td><span class="badge cyan">{{ $r->maximum > 0 ? round(($r->marks / $r->maximum) * 100, 1) : 0 }}%</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="empty">No exam results recorded.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        @elseif($tab === 'attendance')
            <section class="card">
                <header class="card-header">
                    <div><h2>Attendance History</h2></div>
                    <div class="row-actions">
                        <span class="badge green">Present: {{ $attSummary['present'] }}</span>
                        <span class="badge rose">Absent: {{ $attSummary['absent'] }}</span>
                        <span class="badge amber">Late: {{ $attSummary['late'] }}</span>
                    </div>
                </header>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Date</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse($attendance as $a)
                                <tr>
                                    <td>{{ \Illuminate\Support\Carbon::parse($a->day)->format('d M Y') }}</td>
                                    <td><span class="status {{ strtolower($a->status) }}">{{ $a->status }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="empty">No attendance logs yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        @elseif($tab === 'health')
            <section class="card">
                <header class="card-header"><div><h2>Health &amp; Medical Records</h2></div></header>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Checkup / Condition</th><th>Notes</th><th>Date</th></tr></thead>
                        <tbody>
                            @forelse($healthRecords as $hr)
                                <tr>
                                    <td><strong>{{ $hr->condition ?? $hr->blood_group ?? 'Checkup' }}</strong></td>
                                    <td>{{ $hr->notes ?? $hr->allergies ?? '—' }}</td>
                                    <td>{{ $hr->created_at ? \Illuminate\Support\Carbon::parse($hr->created_at)->format('d M Y') : '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="empty">No medical records on file.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        @elseif($tab === 'library')
            <section class="card">
                <header class="card-header"><div><h2>Library Issues</h2></div></header>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Book</th><th>Author</th><th>Issued</th><th>Due</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse($libraryIssues as $li)
                                @php $liStatus = !empty($li->returned_at) ? 'Returned' : ($li->status ?? 'Issued'); @endphp
                                <tr>
                                    <td><strong>{{ $li->book_name }}</strong></td>
                                    <td>{{ $li->author }}</td>
                                    <td>{{ $li->issued_at ?? $li->issued_on ?? '—' }}</td>
                                    <td>{{ $li->due_at ?? $li->due_on ?? '—' }}</td>
                                    <td><span class="badge {{ $liStatus === 'Returned' ? 'green' : 'amber' }}">{{ $liStatus }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="empty">No books issued.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        @elseif($tab === 'hostel')
            <section class="card">
                <header class="card-header"><div><h2>Hostel Bed Allocations</h2></div></header>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Hostel</th><th>Room</th><th>Bed</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse($hostelAllocations as $ha)
                                <tr>
                                    <td><strong>{{ $ha->hostel_name }}</strong></td>
                                    <td>{{ $ha->room_number ?? $ha->allocated_at ?? '—' }}</td>
                                    <td>{{ $ha->bed_number }}</td>
                                    <td><span class="badge green">{{ $ha->status ?? 'Allocated' }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="empty">Not allocated to any hostel.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        @else
            {{-- Default Profile Overview Tab --}}
            <section class="card" style="border-top:3px solid #0284c7">
                <header class="card-header" style="min-height:48px"><div><h2 style="font-size:14.5px">Academic Information</h2></div></header>
                <div class="card-body sp-info-grid">
                    <div><small>ADMISSION NO</small><span class="badge cyan">{{ $student->admission }}</span></div>
                    <div><small>CLASS</small><strong>{{ $student->class_name ?? 'N/A' }}</strong></div>
                    <div><small>CAMPUS</small><strong>{{ $student->school_name ?? 'N/A' }}</strong></div>
                    <div><small>STATUS</small><span class="status {{ strtolower($student->status) }}">{{ $student->status }}</span></div>
                    <div><small>ENROLLED ON</small><strong>{{ $student->created_at ? \Illuminate\Support\Carbon::parse($student->created_at)->format('d F, Y') : '—' }}</strong></div>
                </div>
            </section>

            <section class="card" style="border-top:3px solid #f59e0b">
                <header class="card-header" style="min-height:48px"><div><h2 style="font-size:14.5px">Parent &amp; Guardian Details</h2></div></header>
                <div class="card-body sp-info-grid">
                    <div><small>GUARDIAN NAME</small><strong>{{ $student->guardian }}</strong></div>
                    <div><small>CONTACT PHONE</small><strong>{{ $student->phone }}</strong></div>
                </div>
            </section>

            @if($canHealth || $canLibrary || $canHostel)
            <div class="grid-2" style="gap:14px">
                @if($canHealth)
                <section class="card" style="border-top:3px solid #e11d48">
                    <header class="card-header" style="min-height:48px"><div><h2 style="font-size:14px">Health &amp; Medical</h2></div></header>
                    <div class="card-body">
                        @if($healthRecords->isNotEmpty())
                            <div class="sp-info-grid" style="grid-template-columns:1fr">
                                <div><small>BLOOD GROUP / CONDITION</small><strong>{{ $healthRecords->first()->blood_group ?? $healthRecords->first()->condition ?? 'Recorded' }}</strong></div>
                                <div><small>NOTES</small><strong>{{ $healthRecords->first()->notes ?? 'None' }}</strong></div>
                            </div>
                        @else
                            <p style="font-size:12px;color:var(--muted);margin:0">No medical history recorded.</p>
                        @endif
                    </div>
                </section>
                @endif

                @if($canLibrary || $canHostel)
                <section class="card" style="border-top:3px solid #16a34a">
                    <header class="card-header" style="min-height:48px"><div><h2 style="font-size:14px">Campus Facilities</h2></div></header>
                    <div class="card-body sp-info-grid" style="grid-template-columns:1fr">
                        @if($canLibrary)
                            <div><small>LIBRARY BOOKS</small><strong>{{ $libraryIssues->count() }} issue record(s)</strong></div>
                        @endif
                        @if($canHostel)
                            <div><small>HOSTEL ALLOCATION</small><strong>{{ $hostelAllocations->first()->hostel_name ?? 'Day Scholar' }}</strong></div>
                        @endif
                    </div>
                </section>
                @endif
            </div>
            @endif
        @endif
    </div>
</div>

<style>
.sp-kpi-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:16px}
.sp-kpi{border-radius:12px;padding:16px 18px;color:#fff;box-shadow:0 6px 18px rgba(15,23,42,.10)}
.sp-kpi strong{display:block;font-size:22px;font-weight:800;letter-spacing:-.02em}
.sp-kpi span{display:block;font-size:10px;font-weight:750;letter-spacing:.06em;opacity:.9;margin-top:4px}
.sp-layout{display:grid;grid-template-columns:280px minmax(0,1fr);gap:16px;align-items:start}
.sp-info-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px 16px}
.sp-info-grid small{display:block;font-size:10px;font-weight:800;letter-spacing:.05em;color:#64748b;margin-bottom:3px}
.sp-info-grid strong{font-size:13px;color:var(--ink)}
@media(max-width:980px){.sp-kpi-grid{grid-template-columns:repeat(2,1fr)}.sp-layout{grid-template-columns:1fr}}
@media(max-width:520px){.sp-kpi-grid,.sp-info-grid{grid-template-columns:1fr}}
</style>
@endsection
