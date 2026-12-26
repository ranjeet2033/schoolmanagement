@extends('erp.layout')
@section('title', 'CBT Attempt · '.$exam->name)
@section('content')
<div class="page-heading">
    <div><h1>{{ $exam->name }} — Live CBT Attempt</h1><p>Duration: {{ $exam->duration_minutes }} min · Max Marks: {{ $exam->maximum }}</p></div>
    @if($isStaffReviewer)
        <div class="heading-actions"><a href="{{ route('suite.exams.questions', $exam->id) }}" class="button secondary">← Question Bank</a></div>
    @endif
</div>

<div class="grid-sidebar">
    <section class="card">
        <header class="card-header"><div><h2>Take Exam</h2></div></header>
        @if($canSubmit)
        <form method="post" action="{{ route('suite.exams.submit', $exam->id) }}" class="card-body">
            @csrf
            @if(!$isStaffReviewer && $students->count() === 1)
                @php $onlyStudent = $students->first(); @endphp
                <input type="hidden" name="student_id" value="{{ $onlyStudent->id }}">
                <div style="margin-bottom:14px;padding:10px 12px;border:1px solid var(--line);border-radius:8px;background:var(--canvas);font-size:13px">
                    <strong>Participant:</strong> {{ $onlyStudent->name }} ({{ $onlyStudent->admission }})
                </div>
            @else
                <div class="form-grid" style="grid-template-columns:1fr;margin-bottom:14px">
                    <label>Student *
                        <select name="student_id" required>
                            @foreach($students as $st)<option value="{{ $st->id }}">{{ $st->name }} ({{ $st->admission }})</option>@endforeach
                        </select>
                    </label>
                </div>
            @endif
            @forelse($questions as $idx => $q)
                <div style="border:1px solid var(--line);border-radius:8px;padding:12px;margin-bottom:10px">
                    <strong style="display:block;margin-bottom:8px">Q{{ $idx + 1 }}. {{ $q->question }} <small style="color:var(--muted)">({{ $q->marks }} marks)</small></strong>
                    <div style="display:grid;gap:6px;font-size:13px">
                        <label><input type="radio" name="answers[{{ $q->id }}]" value="A" required> A) {{ $q->option_a }}</label>
                        <label><input type="radio" name="answers[{{ $q->id }}]" value="B"> B) {{ $q->option_b }}</label>
                        @if($q->option_c)<label><input type="radio" name="answers[{{ $q->id }}]" value="C"> C) {{ $q->option_c }}</label>@endif
                        @if($q->option_d)<label><input type="radio" name="answers[{{ $q->id }}]" value="D"> D) {{ $q->option_d }}</label>@endif
                    </div>
                </div>
            @empty
                <p class="empty">Add questions in the Question Bank first.</p>
            @endforelse
            @if($questions->isNotEmpty())
                <button type="submit" class="button btn-orange">Submit &amp; Auto-Grade</button>
            @endif
        </form>
        @else
            <p class="empty">This exam is not accepting submissions.</p>
        @endif
    </section>

    <section class="card" style="align-self:start">
        <header class="card-header"><div><h2>{{ $isStaffReviewer ? 'Submitted Attempts (Staff Review)' : 'My Submitted Attempts' }}</h2></div></header>
        <div class="table-wrap">
            <table><thead><tr><th>Student</th><th>Score</th></tr></thead><tbody>
                @forelse($attempts as $a)
                    <tr><td>{{ $a->student_name }}</td><td><strong>{{ $a->score }} / {{ $a->total_marks }}</strong></td></tr>
                @empty
                    <tr><td colspan="2" class="empty">No attempts yet.</td></tr>
                @endforelse
            </tbody></table>
        </div>
    </section>
</div>
@endsection
