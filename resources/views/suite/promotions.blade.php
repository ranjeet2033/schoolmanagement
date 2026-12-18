@extends('erp.layout')
@section('title', 'Student Promotion & Undo')
@section('content')
<div class="page-heading">
    <div><h1>Student Promotion &amp; Year Rollover</h1><p>Bulk promote students to the next class with one-click promotion undo.</p></div>
</div>

<div class="grid-sidebar">
    <section class="card">
        <header class="card-header"><div><h2>Promote Class</h2></div></header>
        <form method="post" action="{{ route('suite.promotions.store') }}" class="card-body">
            @csrf
            <div class="form-grid" style="grid-template-columns:repeat(3,1fr)">
                <label>School *<select name="school_id" required>@foreach($schools as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></label>
                <label>From Class *<select name="from_class_id" required>@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></label>
                <label>To Class *<select name="to_class_id" required>@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></label>
            </div>
            <button type="submit" class="button btn-orange">Promote All Active Students</button>
        </form>
    </section>

    <section class="card">
        <header class="card-header"><div><h2>Promotion History (Undoable)</h2></div></header>
        <div class="table-wrap">
            <table><thead><tr><th>From</th><th>To</th><th>By</th><th>Action</th></tr></thead><tbody>
                @forelse($history as $h)
                    <tr>
                        <td>{{ $h->from_class }}</td>
                        <td><strong>{{ $h->to_class }}</strong></td>
                        <td>{{ $h->promoted_by }}</td>
                        <td>
                            @if($h->undone_at)<span class="badge gray">Undone</span>
                            @else
                                <form method="post" action="{{ route('suite.promotions.undo', $h->id) }}">@csrf<button type="submit" class="danger-link">Undo Promotion</button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">No promotions recorded yet.</td></tr>
                @endforelse
            </tbody></table>
        </div>
    </section>
</div>
@endsection
