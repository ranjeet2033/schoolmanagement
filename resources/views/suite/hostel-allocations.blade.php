@extends('erp.layout')
@section('title', 'Hostel Room Allocation')
@section('content')
<div class="page-heading">
    <div><h1>Hostel Room Allocation</h1><p>Assign students to hostel rooms and track bed occupancy.</p></div>
    <div class="heading-actions"><a href="{{ route('erp.index', 'hostels') }}" class="button secondary">← Hostel Rooms</a></div>
</div>

<div class="grid-sidebar">
    <section class="card">
        <header class="card-header"><div><h2>Active Allocations</h2></div></header>
        <div class="table-wrap">
            <table><thead><tr><th>Hostel &amp; Room</th><th>Student</th><th>Bed #</th><th>Allocated</th><th>Status</th></tr></thead><tbody>
                @forelse($allocations as $a)
                    <tr><td><strong>{{ $a->hostel_name }}</strong></td><td>{{ $a->student_name }}</td><td><code>{{ $a->bed_number }}</code></td><td>{{ $a->allocated_at }}</td><td><span class="badge green">{{ $a->status }}</span></td></tr>
                @empty
                    <tr><td colspan="5" class="empty">No hostel allocations yet.</td></tr>
                @endforelse
            </tbody></table>
        </div>
    </section>

    <section class="card" style="align-self:start">
        <header class="card-header"><div><h2>Allocate Bed</h2></div></header>
        <form method="post" action="{{ route('suite.hostel-allocations.store') }}" class="card-body">
            @csrf
            <div class="form-grid" style="grid-template-columns:1fr">
                <label>Hostel Room *<select name="hostel_id" required>@foreach($hostels as $h)<option value="{{ $h->id }}">{{ $h->name }} ({{ $h->occupied }}/{{ $h->capacity }})</option>@endforeach</select></label>
                <label>Student *<select name="student_id" required>@foreach($students as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></label>
                <label>Bed Number *<input type="text" name="bed_number" required placeholder="e.g. B-104"></label>
            </div>
            <button type="submit" class="button btn-cyan" style="width:100%">Allocate Bed</button>
        </form>
    </section>
</div>
@endsection
