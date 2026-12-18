@extends('erp.layout')
@section('title', 'CBT Questions · '.$exam->name)
@section('content')
<div class="page-heading">
    <div><h1>{{ $exam->name }} — Question Bank</h1><p>{{ $exam->question_type }} · {{ $exam->duration_minutes }} min · Max {{ $exam->maximum }} marks</p></div>
    <div class="heading-actions"><a href="{{ route('erp.index', 'online_exams') }}" class="button secondary">← Back to Online Exams</a></div>
</div>

<div class="grid-sidebar">
    <section class="card">
        <header class="card-header"><div><h2>Questions ({{ $questions->count() }})</h2></div></header>
        <div class="card-body" style="display:grid;gap:12px">
            @forelse($questions as $idx => $q)
                <div style="border:1px solid var(--line);border-radius:8px;padding:12px">
                    <strong>Q{{ $idx + 1 }}. {{ $q->question }}</strong> <span class="badge gray">{{ $q->marks }} marks</span>
                    <div style="font-size:12px;color:var(--muted);margin-top:6px">
                        A) {{ $q->option_a }} · B) {{ $q->option_b }} @if($q->option_c)· C) {{ $q->option_c }}@endif @if($q->option_d)· D) {{ $q->option_d }}@endif
                    </div>
                    <small style="color:#16a34a;font-weight:700">Correct: Option {{ $q->correct_option }}</small>
                </div>
            @empty
                <p class="empty">No questions added to this exam yet.</p>
            @endforelse
        </div>
    </section>

    <section class="card" style="align-self:start">
        <header class="card-header"><div><h2>Add Question</h2></div></header>
        <form method="post" action="{{ route('suite.exams.question.add', $exam->id) }}" class="card-body">
            @csrf
            <div class="form-grid" style="grid-template-columns:1fr">
                <label>Question *<textarea name="question" rows="2" required></textarea></label>
                <label>Option A *<input type="text" name="option_a" required></label>
                <label>Option B *<input type="text" name="option_b" required></label>
                <label>Option C<input type="text" name="option_c"></label>
                <label>Option D<input type="text" name="option_d"></label>
                <label>Correct Option<select name="correct_option"><option>A</option><option>B</option><option>C</option><option>D</option></select></label>
                <label>Marks *<input type="number" name="marks" required min="1" value="5"></label>
            </div>
            <button type="submit" class="button btn-purple" style="width:100%">Add Question</button>
        </form>
    </section>
</div>
@endsection
