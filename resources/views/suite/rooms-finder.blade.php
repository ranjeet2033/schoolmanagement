@extends('erp.layout')
@section('title', 'Free-Room Finder')
@section('content')
<div class="page-heading">
    <div><h1>Free-Room Finder</h1><p>Find available classrooms, auditoriums, and activity halls by capacity &amp; type.</p></div>
    <div class="heading-actions"><a href="{{ route('erp.index', 'rooms') }}" class="button secondary">← Manage Rooms</a></div>
</div>

<section class="card card-body" style="margin-bottom:16px">
    <form method="get" action="{{ route('suite.rooms-finder') }}" class="row-actions">
        <input type="number" name="capacity" value="{{ request('capacity') }}" placeholder="Min capacity (e.g. 30)" style="border:1px solid var(--line);border-radius:7px;padding:7px 10px">
        <select name="room_type" style="border:1px solid var(--line);border-radius:7px;padding:7px 10px">
            <option value="">All Room Types</option>
            @foreach(['Classroom', 'Auditorium', 'Staff Room', 'Activity Hall'] as $rt)<option @selected(request('room_type')===$rt)>{{ $rt }}</option>@endforeach
        </select>
        <button type="submit" class="button btn-cyan">Find Free Rooms</button>
    </form>
</section>

<div class="grid-3">
    @forelse($rooms as $r)
        <section class="card card-body">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
                <strong>{{ $r->name }}</strong>
                <span class="badge green">Available</span>
            </div>
            <small style="color:var(--muted);display:block">{{ $r->school_name }} · {{ $r->floor }}</small>
            <p style="margin-top:8px;font-size:13px">{{ $r->room_type }} · Capacity: <strong>{{ $r->capacity }}</strong></p>
        </section>
    @empty
        <p class="card empty">No free rooms match your criteria.</p>
    @endforelse
</div>
@endsection
