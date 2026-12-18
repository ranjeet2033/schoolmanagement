@extends('erp.layout')
@section('title', 'Lab Management Desk')
@section('content')
<div class="page-heading">
    <div><h1>Lab Issue Desk &amp; Practical Register</h1><p>Track science/computer practicals, apparatus issue/return, and lab incidents.</p></div>
    <div class="heading-actions"><a href="{{ route('erp.index', 'labs') }}" class="button secondary">← Manage Labs</a></div>
</div>

<div class="grid-sidebar">
    <section class="card">
        <header class="card-header"><div><h2>Lab Activity Log</h2></div></header>
        <div class="table-wrap">
            <table><thead><tr><th>Lab</th><th>Type</th><th>Title / Apparatus</th><th>Person</th><th>Date</th><th>Status</th><th>Action</th></tr></thead><tbody>
                @forelse($logs as $l)
                    <tr>
                        <td>{{ $l->lab_name }}</td>
                        <td><span class="badge cyan">{{ $l->log_type }}</span></td>
                        <td><strong>{{ $l->title }}</strong></td>
                        <td>{{ $l->person_name }}</td>
                        <td>{{ $l->log_date }}</td>
                        <td><span class="status {{ strtolower($l->status) }}">{{ $l->status }}</span></td>
                        <td>
                            @if($l->status === 'Issued' || $l->status === 'Open')
                                <form method="post" action="{{ route('suite.lab-desk.return', $l->id) }}">@csrf
                                    <button type="submit" class="button primary" style="min-height:28px;padding:3px 9px;font-size:11px">Mark Returned</button>
                                </form>
                            @else — @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">No lab logs recorded.</td></tr>
                @endforelse
            </tbody></table>
        </div>
    </section>

    <section class="card" style="align-self:start">
        <header class="card-header"><div><h2>Log Practical / Issue</h2></div></header>
        <form method="post" action="{{ route('suite.lab-desk.store') }}" class="card-body">
            @csrf
            <div class="form-grid" style="grid-template-columns:1fr">
                <label>Lab *<select name="lab_id" required>@foreach($labs as $lb)<option value="{{ $lb->id }}">{{ $lb->name }}</option>@endforeach</select></label>
                <label>Type *<select name="log_type"><option>Practical</option><option>Apparatus Issue</option><option>Incident</option></select></label>
                <label>Title / Apparatus *<input type="text" name="title" required placeholder="e.g. Microscope #4 or Titration"></label>
                <label>Student / Teacher *<input type="text" name="person_name" required></label>
                <label>Date *<input type="date" name="log_date" required value="{{ now()->toDateString() }}"></label>
            </div>
            <button type="submit" class="button btn-orange" style="width:100%">Save Entry</button>
        </form>
    </section>
</div>
@endsection
