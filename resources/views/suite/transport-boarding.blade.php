@extends('erp.layout')
@section('title', 'Transport Boarding Register')
@section('content')
<div class="page-heading">
    <div><h1>Transport Boarding Register</h1><p>Daily student pickup &amp; drop boarding logs per route.</p></div>
    <div class="heading-actions"><a href="{{ route('erp.index', 'transport') }}" class="button secondary">← Manage Routes</a></div>
</div>

<div class="grid-sidebar">
    <section class="card">
        <header class="card-header"><div><h2>Boarding Log</h2></div></header>
        <div class="table-wrap">
            <table><thead><tr><th>Route</th><th>Student</th><th>Date</th><th>Direction</th><th>Status</th></tr></thead><tbody>
                @forelse($boardings as $b)
                    <tr><td><strong>{{ $b->route_name }}</strong></td><td>{{ $b->student_name }}</td><td>{{ $b->boarding_date }}</td><td><span class="badge cyan">{{ $b->direction }}</span></td><td><span class="badge green">{{ $b->status }}</span></td></tr>
                @empty
                    <tr><td colspan="5" class="empty">No boarding logs yet.</td></tr>
                @endforelse
            </tbody></table>
        </div>
    </section>

    @if(auth()->user()->hasPermission('records.write'))
    <section class="card" style="align-self:start">
        <header class="card-header"><div><h2>Mark Boarding</h2></div></header>
        <form method="post" action="{{ route('suite.transport-boarding.store') }}" class="card-body">
            @csrf
            <div class="form-grid" style="grid-template-columns:1fr">
                <label>Route *<select name="transport_id" required>@foreach($routes as $r)<option value="{{ $r->id }}">{{ $r->name }} ({{ $r->vehicle }})</option>@endforeach</select></label>
                <label>Student *<select name="student_id" required>@foreach($students as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></label>
                <label>Direction<select name="direction"><option>Pickup</option><option>Drop</option></select></label>
            </div>
            <button type="submit" class="button btn-orange" style="width:100%">Record Boarding</button>
        </form>
    </section>
    @endif
</div>
@endsection
