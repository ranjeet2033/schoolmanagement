@extends('erp.layout')
@section('title', 'Holistic Progress Card (HPC)')
@section('content')
<div class="page-heading">
    <div><h1>Holistic Progress Card (HPC)</h1><p>360° student academic, attendance &amp; competency report card.</p></div>
    <div class="heading-actions no-print">
        @if($students->isNotEmpty())
            <form method="get" action="{{ route('suite.hpc') }}" class="row-actions">
                <select name="student_id" aria-label="Select student" onchange="this.form.submit()" style="border:1px solid var(--line);border-radius:7px;padding:7px 10px">
                    @foreach($students as $st)<option value="{{ $st->id }}" @selected($student && $student->id === $st->id)>{{ $st->name }} ({{ $st->admission }})</option>@endforeach
                </select>
            </form>
        @endif
        @if(auth()->user()->hasPermission('module.results'))
            <a href="{{ route('suite.certificates') }}" class="button secondary">Certificates</a>
        @endif
        @if($student)
            <button type="button" class="button btn-cyan" onclick="window.print()">Print Report Card</button>
        @endif
    </div>
</div>

@if($student)
@php
    $totalObtained = (float) $results->sum('marks');
    $totalMax = (float) $results->sum('maximum');
    $overallPct = $totalMax > 0 ? round(($totalObtained / $totalMax) * 100, 1) : 0;
    $grade = $totalMax <= 0 ? '—' : ($overallPct >= 90 ? 'A+' : ($overallPct >= 75 ? 'A' : ($overallPct >= 60 ? 'B' : ($overallPct >= 40 ? 'C' : 'Needs Support'))));
    $attPct = $attTotal ? round(($attPresent / $attTotal) * 100, 1) : 0;
@endphp
<section class="card card-body">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;border-bottom:2px solid var(--line);padding-bottom:14px;margin-bottom:16px">
        <div>
            <h2 style="font-size:22px;margin:0">{{ $school->name ?? 'School' }}</h2>
            <p style="color:var(--muted);margin:4px 0 0">Holistic Progress Card · Academic Session 2026–27</p>
        </div>
        <div style="display:flex;align-items:center;gap:10px">
            <span class="badge cyan">{{ $class->name ?? 'Class' }}</span>
            <span class="badge {{ $overallPct >= 60 ? 'green' : ($totalMax > 0 ? 'amber' : 'gray') }}">Grade: {{ $grade }} ({{ $overallPct }}%)</span>
            @if(!empty($student->admission))
                <div style="padding:3px;background:#fff;border:1px solid var(--line);border-radius:6px">
                    {!! \App\Support\QrSvg::render((string) $student->admission, 52) !!}
                </div>
            @endif
        </div>
    </div>

    <div class="grid-4" style="margin-bottom:16px">
        <div class="stat-mini"><small>Student Name</small><strong style="font-size:16px">{{ $student->name }}</strong><span>Adm: {{ $student->admission }}</span></div>
        <div class="stat-mini"><small>Guardian</small><strong style="font-size:16px">{{ $student->guardian ?: '—' }}</strong><span>{{ $student->phone ?: 'No phone' }}</span></div>
        <div class="stat-mini"><small>Attendance</small><strong style="font-size:18px;color:#16a34a">{{ $attPct }}%</strong><span>{{ $attPresent }} / {{ $attTotal }} days present</span></div>
        <div class="stat-mini"><small>Scholastic &amp; Skills</small><strong style="font-size:18px;color:#4f46e5">{{ $totalMax > 0 ? "{$totalObtained} / {$totalMax}" : $competencies->count() . ' skills' }}</strong><span>{{ $results->count() }} exams · {{ $competencies->count() }} skills</span></div>
    </div>

    <div class="grid-2">
        <section class="card">
            <header class="card-header"><div><h2>Scholastic Results</h2></div></header>
            <div class="table-wrap">
                <table><thead><tr><th>Exam / Subject</th><th>Marks</th><th>Max</th><th>%</th></tr></thead><tbody>
                    @forelse($results as $r)
                        @php $rp = $r->maximum ? round(($r->marks / $r->maximum) * 100, 1) : 0; @endphp
                        <tr><td>{{ $r->exam_name }}</td><td><strong>{{ $r->marks }}</strong></td><td>{{ $r->maximum }}</td><td><span class="badge {{ $rp >= 60 ? 'green' : ($rp >= 40 ? 'amber' : 'rose') }}">{{ $rp }}%</span></td></tr>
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
                        @php $cTone = match ($c->level) { 'Exemplary' => 'green', 'Proficient' => 'blue', 'Developing' => 'amber', default => 'gray' }; @endphp
                        <tr>
                            <td>{{ $c->domain }}</td>
                            <td>
                                <strong>{{ $c->name }}</strong>
                                @if(!empty($c->remarks))<small style="display:block;color:var(--muted)">{{ $c->remarks }}</small>@endif
                            </td>
                            <td><span class="badge {{ $cTone }}">{{ $c->level }}</span></td>
                        </tr>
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
