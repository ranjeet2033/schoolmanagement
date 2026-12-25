@extends('erp.layout')
@section('title', 'Free-Room Finder')
@section('content')
<div class="page-heading">
    <div><h1>Free-Room Finder</h1><p>Find available classrooms, auditoriums, and activity halls by capacity &amp; type.</p></div>
    <div class="heading-actions">
        <a href="{{ route('suite.room-bookings') }}" class="button secondary">Room Bookings</a>
        <a href="{{ route('erp.index', 'rooms') }}" class="button secondary">← Manage Rooms</a>
    </div>
</div>

<section class="card card-body" style="margin-bottom:16px">
    <form method="get" action="{{ route('suite.rooms-finder') }}" class="row-actions">
        <input type="number" name="capacity" min="1" value="{{ request('capacity') }}" placeholder="Min capacity (e.g. 30)" style="border:1px solid var(--line);border-radius:7px;padding:7px 10px">
        <select name="room_type" style="border:1px solid var(--line);border-radius:7px;padding:7px 10px">
            <option value="">All Room Types</option>
            @foreach(['Classroom', 'Auditorium', 'Staff Room', 'Activity Hall'] as $rt)<option @selected(request('room_type')===$rt)>{{ $rt }}</option>@endforeach
        </select>
        <button type="submit" class="button btn-cyan">Find Free Rooms</button>
        @if(request()->filled('capacity') || request()->filled('room_type'))
            <a href="{{ route('suite.rooms-finder') }}" class="button secondary">Reset</a>
        @endif
    </form>
</section>

<div class="grid-3">
    @forelse($rooms as $r)
        <section class="card card-body">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
                <strong>{{ $r->name }}</strong>
                <span class="badge green">Available</span>
            </div>
            <small style="color:var(--muted);display:block">{{ $r->school_name }}{{ !empty($r->floor) ? ' · ' . $r->floor : '' }}</small>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:10px;gap:8px">
                <span style="font-size:13px">{{ $r->room_type }} · Capacity: <strong>{{ $r->capacity }}</strong></span>
                <a href="{{ route('suite.room-bookings', ['room_id' => $r->id]) }}" class="text-link" style="font-size:12px;font-weight:700;white-space:nowrap">Book Room →</a>
            </div>
        </section>
    @empty
        <p class="card empty" style="grid-column:1/-1">No free rooms match your criteria.</p>
    @endforelse
</div>
@endsection
