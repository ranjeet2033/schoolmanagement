@extends('erp.layout')
@section('title', 'Room Bookings & Maintenance')
@section('content')
<div class="page-heading">
    <div><h1>Room Bookings &amp; Maintenance Tickets</h1><p>Approve teacher room requests and track facility maintenance.</p></div>
    <div class="heading-actions"><a href="{{ route('suite.rooms-finder') }}" class="button secondary">Free-Room Finder</a></div>
</div>

<div class="grid-sidebar">
    <section class="card">
        <header class="card-header"><div><h2>Bookings &amp; Tickets</h2></div></header>
        <div class="table-wrap">
            <table><thead><tr><th>Room</th><th>Type</th><th>Requested By</th><th>Purpose</th><th>Date &amp; Slot</th><th>Status</th><th>Action</th></tr></thead><tbody>
                @forelse($bookings as $b)
                    <tr>
                        <td><strong>{{ $b->room_name }}</strong></td>
                        <td><span class="badge {{ $b->booking_type === 'Maintenance' ? 'rose' : 'cyan' }}">{{ $b->booking_type }}</span></td>
                        <td>{{ $b->requested_by }}</td>
                        <td>{{ $b->purpose }}</td>
                        <td>{{ $b->booking_date }} · {{ $b->time_slot }}</td>
                        <td><span class="status {{ strtolower($b->status) }}">{{ $b->status }}</span></td>
                        <td>
                            @if($b->status === 'Pending')
                                <form method="post" action="{{ route('suite.room-bookings.approve', $b->id) }}">@csrf
                                    <button type="submit" class="button primary" style="min-height:28px;padding:3px 9px;font-size:11px">Approve</button>
                                </form>
                            @else — @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">No room bookings or tickets yet.</td></tr>
                @endforelse
            </tbody></table>
        </div>
    </section>

    <section class="card" style="align-self:start">
        <header class="card-header"><div><h2>New Request</h2></div></header>
        <form method="post" action="{{ route('suite.room-bookings.store') }}" class="card-body">
            @csrf
            <div class="form-grid" style="grid-template-columns:1fr">
                <label>Room *<select name="room_id" required>@foreach($rooms as $rm)<option value="{{ $rm->id }}">{{ $rm->name }}</option>@endforeach</select></label>
                <label>Type<select name="booking_type"><option>Booking</option><option>Maintenance</option></select></label>
                <label>Requested By *<input type="text" name="requested_by" required></label>
                <label>Purpose / Issue *<input type="text" name="purpose" required></label>
                <label>Date *<input type="date" name="booking_date" required value="{{ now()->toDateString() }}"></label>
                <label>Time Slot *<input type="text" name="time_slot" required value="10:00 - 11:00"></label>
            </div>
            <button type="submit" class="button btn-cyan" style="width:100%">Submit Request</button>
        </form>
    </section>
</div>
@endsection
