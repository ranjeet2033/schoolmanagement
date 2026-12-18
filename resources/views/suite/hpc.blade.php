@extends('erp.layout')
@section('title', 'Holistic Progress Card (HPC)')
@section('content')
<div class="page-heading">
    <div><h1>Holistic Progress Card (HPC)</h1><p>360° student academic, attendance &amp; competency report card.</p></div>
    <div class="heading-actions no-print">
        <form method="get" action="{{ route('suite.hpc') }}" class="row-actions">
            <select name="student_id" onchange="this.form.submit()" style="border:1px solid var(--line);border-radius:7px;padding:7px 10px">
                @foreach($students as $st)<option value="{{ $st->id }}" @selected($student && $student->id === $st->id)>{{ $st->name }} ({{ $st->admission }})</option>@endforeach
            </select>
        </form>
        <button type="button" class="button btn-cyan" onclick="window.print()">Print Report Card</button>
    </div>
</div>

@if($student)
<section class="card card-body">
    <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:2px solid var(--line);padding-bottom:14px;margin-bottom:16px">
        <div>
            <h2 style="font-size:22px">{{ $school->name ?? 'School' }}</h2>
            <p style="color:var(--muted)">Holistic Progress Card · Academic Session 2026–27</p>
        </div>
        <span class="badge cyan">{{ $class->name ?? 'Class' }}</span>
    </div>

    <div class="grid-4" style="margin-bottom:16px">
        <div class="stat-mini"><small>Student Name</small><strong style="font-size:16px">{{ $student->name }}</strong><span>Adm: {{ $student->admission }}</span></div>
        <div class="stat-mini"><small>Guardian</small><strong style="font-size:16px">{{ $student->guardian }}</strong><span>{{ $student->phone }}</span></div>
        <div class="stat-mini"><small>Attendance</small><strong style="font-size:18px;color:#16a34a">{{ $attTotal ? round(($attPresent/$attTotal)*100) : 0 }}%</strong><span>{{ $attPresent }} / {{ $attTotal }} days</span></div>
        <div class="stat-mini"><small>Competencies</small><strong style="font-size:18px">{{ $competencies->count() }}</strong><span>Evaluated skills</span></div>
    </div>

    <div class="grid-2">
        <section class="card">
            <header class="card-header"><div><h2>Scholastic Results</h2></div></header>
            <div class="table-wrap">
                <table><thead><tr><th>Exam / Subject</th><th>Marks</th><th>Max</th><th>%</th></tr></thead><tbody>
                    @forelse($results as $r)
                        <tr><td>{{ $r->exam_name }}</td><td><strong>{{ $r->marks }}</strong></td><td>{{ $r->maximum }}</td><td>{{ $r->maximum ? round(($r->marks/$r->maximum)*100) : 0 }}%</td></tr>
                    @empty
                        <tr><td colspan="4" class="empty">No exam results recorded yet.</td></tr>
                    @endforelse
                </tbody></table>
            </div>
        </section>
        <section class="card">
            <header class="card-header"><div><h2>CBC Competencies &amp; Skills</h2></div></header>
            <div class="table-wrap">
                <table><thead><tr><th>Domain</th><th>Competency</th><th>Level</th></tr></thead><tbody>
                    @forelse($competencies as $c)
                        <tr><td>{{ $c->domain }}</td><td>{{ $c->name }}</td><td><span class="badge green">{{ $c->level }}</span></td></tr>
                    @empty
                        <tr><td colspan="3" class="empty">No competency evaluations recorded yet.</td></tr>
                    @endforelse
                </tbody></table>
            </div>
        </section>
    </div>
</section>
@else
<p class="card empty">No students found in the system yet.</p>
@endif
@endsection
