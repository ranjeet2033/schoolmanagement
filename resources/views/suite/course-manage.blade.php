@extends('erp.layout')
@section('title', 'LMS · '.$course->name)
@section('content')
<div class="page-heading">
    <div><h1>{{ $course->name }}</h1><p>Instructor: {{ $course->instructor }} · {{ $school->name ?? 'Platform' }}</p></div>
    <div class="heading-actions"><a href="{{ route('erp.index', 'online_courses') }}" class="button secondary">← Back to Courses</a></div>
</div>

<div class="grid-sidebar">
    <section class="card">
        <header class="card-header"><div><h2>Course Lessons ({{ $lessons->count() }})</h2></div><span class="badge green">{{ $course->status }}</span></header>
        <div class="table-wrap">
            <table><thead><tr><th>#</th><th>Lesson</th><th>Type</th><th>Duration</th><th>Resource</th></tr></thead><tbody>
                @forelse($lessons as $idx => $l)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td><strong>{{ $l->title }}</strong></td>
                        <td><span class="badge cyan">{{ $l->lesson_type }}</span></td>
                        <td>{{ $l->duration_min }} min</td>
                        <td>@if($l->content_url)<a href="{{ $l->content_url }}" target="_blank" class="text-link">Open</a>@else — @endif</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">No lessons added yet.</td></tr>
                @endforelse
            </tbody></table>
        </div>
    </section>

    @if(auth()->user()->hasPermission('records.write'))
    <section class="card" style="align-self:start">
        <header class="card-header"><div><h2>Add Lesson</h2></div></header>
        <form method="post" action="{{ route('suite.courses.lesson', $course->id) }}" class="card-body">
            @csrf
            <div class="form-grid" style="grid-template-columns:1fr">
                <label>Lesson Title *<input type="text" name="title" required></label>
                <label>Type<select name="lesson_type"><option>Video</option><option>PDF Notes</option><option>Audio</option><option>Quiz</option></select></label>
                <label>Content URL<input type="text" name="content_url" placeholder="https://..."></label>
                <label>Duration (min) *<input type="number" name="duration_min" required min="1" value="15"></label>
            </div>
            <button type="submit" class="button btn-cyan" style="width:100%">Add Lesson</button>
        </form>
    </section>
    @endif
</div>
@endsection
