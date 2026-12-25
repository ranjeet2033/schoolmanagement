@extends('erp.layout')
@section('title', 'Room Bookings & Maintenance')
@section('content')
@php
    $u = auth()->user();
    $canWrite = $u && $u->hasPermission('records.write');
    $exportParams = array_filter([
        'room_id' => $roomId,
        'booking_type' => $bookingType,
        'status' => $status,
        'date' => $date,
        'q' => $search,
        'export' => 'csv',
    ], fn ($v) => $v !== null && $v !== '');
@endphp

<div class="page-heading">
    <div>
        <h1>Room Bookings &amp; Maintenance Tickets</h1>
        <p>Approve teacher room requests, prevent slot conflicts, and track facility maintenance.</p>
    </div>
    <div class="heading-actions">
        <a href="{{ route('suite.room-bookings', $exportParams) }}" class="button secondary">Export CSV</a>
        <a href="{{ route('suite.rooms-finder') }}" class="button secondary">Free-Room Finder</a>
        <a href="{{ route('erp.index', 'rooms') }}" class="button secondary">&larr; Manage Rooms</a>
    </div>
</div>

@if(session('status'))
    <div class="flash ok" style="margin-bottom:14px">{{ session('status') }}</div>
@endif
@if($errors->any())
    <div class="flash err" style="margin-bottom:14px">{{ $errors->first() }}</div>
@endif

<section class="rb-kpi-grid" style="margin-bottom:16px">
    <div class="card card-body">
        <small class="rb-kpi-label" style="color:#0284c7">TOTAL ROOMS</small>
        <strong class="rb-kpi-value">{{ number_format($summary['total_rooms']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="rb-kpi-label" style="color:#d97706">PENDING REQUESTS</small>
        <strong class="rb-kpi-value" style="color:#d97706">{{ number_format($summary['pending_requests']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="rb-kpi-label" style="color:#059669">APPROVED BOOKINGS</small>
        <strong class="rb-kpi-value" style="color:#059669">{{ number_format($summary['approved_bookings']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="rb-kpi-label" style="color:#dc2626">OPEN MAINTENANCE</small>
        <strong class="rb-kpi-value" style="color:#dc2626">{{ number_format($summary['open_maintenance']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="rb-kpi-label" style="color:#7c3aed">TODAY'S APPROVED</small>
        <strong class="rb-kpi-value" style="color:#7c3aed">{{ number_format($summary['today_bookings']) }}</strong>
    </div>
</section>

@if($rooms->isNotEmpty())
<section class="rb-cards-grid" style="margin-bottom:16px">
    @foreach($rooms as $rm)
        @php $isSelected = $roomId === (int) $rm->id; @endphp
        <a href="{{ route('suite.room-bookings', $isSelected ? [] : ['room_id' => $rm->id]) }}"
           class="card card-body rb-dir-card {{ $isSelected ? 'is-selected' : '' }}">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px">
                <div>
                    <strong style="font-size:14px;display:block;color:var(--ink)">{{ $rm->name }}</strong>
                    <small style="color:var(--muted)">{{ $rm->room_type ?: 'Room' }}{{ !empty($rm->capacity) ? ' · ' . $rm->capacity . ' seats' : '' }}</small>
                </div>
                @if($rm->pending_count > 0)
                    <span class="badge amber">{{ $rm->pending_count }} pending</span>
                @elseif(($rm->status ?? 'Available') === 'Maintenance')
                    <span class="badge rose">Maintenance</span>
                @else
                    @php $rmBadge = ($rm->status ?? '') === 'Maintenance' ? 'amber' : 'green'; @endphp
                    <span class="badge {{ $rmBadge }}">{{ $rm->status ?: 'Available' }}</span>
                @endif
            </div>
            @if(!empty($rm->floor))
                <div style="margin-top:8px;font-size:11px;color:var(--muted)">Floor: <strong>{{ $rm->floor }}</strong></div>
            @endif
        </a>
    @endforeach
</section>
@endif

<section class="card card-body" style="margin-bottom:16px">
    <form method="get" action="{{ route('suite.room-bookings') }}" style="display:flex;flex-wrap:wrap;gap:10px;align-items:end">
        <label style="flex:1;min-width:150px">
            <span class="rb-filter-label">Room</span>
            <select name="room_id" class="rb-input">
                <option value="">All Rooms</option>
                @foreach($rooms as $rm)
                    <option value="{{ $rm->id }}" @selected($roomId === (int) $rm->id)>{{ $rm->name }}</option>
                @endforeach
            </select>
        </label>
        <label style="min-width:130px">
            <span class="rb-filter-label">Type</span>
            <select name="booking_type" class="rb-input">
                <option value="">All Types</option>
                @foreach(['Booking', 'Maintenance'] as $t)
                    <option value="{{ $t }}" @selected($bookingType === $t)>{{ $t }}</option>
                @endforeach
            </select>
        </label>
        <label style="min-width:135px">
            <span class="rb-filter-label">Status</span>
            <select name="status" class="rb-input">
                <option value="">All Statuses</option>
                @foreach(['Pending', 'Approved', 'Resolved', 'Rejected', 'Cancelled'] as $st)
                    <option value="{{ $st }}" @selected($status === $st)>{{ $st }}</option>
                @endforeach
            </select>
        </label>
        <label style="min-width:140px">
            <span class="rb-filter-label">Date</span>
            <input type="date" name="date" value="{{ $date }}" class="rb-input">
        </label>
        <label style="flex:1.2;min-width:160px">
            <span class="rb-filter-label">Search</span>
            <input type="text" name="q" value="{{ $search }}" placeholder="Requested by, purpose, room..." class="rb-input">
        </label>
        <div style="display:flex;gap:8px">
            <button type="submit" class="button btn-cyan">Filter</button>
            @if($roomId || $bookingType !== '' || $status !== '' || $date !== '' || $search !== '')
                <a href="{{ route('suite.room-bookings') }}" class="button secondary">Reset</a>
            @endif
        </div>
    </form>
</section>

<div class="{{ $canWrite ? 'grid-sidebar' : '' }}">
    <section class="card">
        <header class="card-header">
            <div>
                <h2>Bookings &amp; Tickets</h2>
                <small style="color:var(--muted)">Showing {{ $bookings->count() }} {{ \Illuminate\Support\Str::plural('request', $bookings->count()) }}</small>
            </div>
        </header>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Room</th>
                        <th>Type</th>
                        <th>Requested By</th>
                        <th>Purpose</th>
                        <th>Date &amp; Slot</th>
                        <th>Status</th>
                        @if($canWrite)
                            <th>Action</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($bookings as $b)
                        <tr>
                            <td>
                                <strong>{{ $b->room_name }}</strong>
                                @if(!empty($b->room_type))
                                    <div style="font-size:11px;color:var(--muted)">{{ $b->room_type }}{{ !empty($b->room_floor) ? ' · ' . $b->room_floor : '' }}</div>
                                @endif
                            </td>
                            <td><span class="badge {{ $b->booking_type === 'Maintenance' ? 'rose' : 'cyan' }}">{{ $b->booking_type }}</span></td>
                            <td>{{ $b->requested_by }}</td>
                            <td>{{ $b->purpose }}</td>
                            <td>{{ $b->booking_date }} &middot; {{ $b->time_slot }}</td>
                            <td><span class="status {{ strtolower($b->status) }}">{{ $b->status }}</span></td>
                            @if($canWrite)
                                <td>
                                    <div class="row-actions" style="gap:6px">
                                        @if($b->status === 'Pending')
                                            <form method="post" action="{{ route('suite.room-bookings.approve', $b->id) }}">
                                                @csrf
                                                <button type="submit" class="button primary" style="min-height:28px;padding:3px 9px;font-size:11px">
                                                    {{ $b->booking_type === 'Maintenance' ? 'Resolve' : 'Approve' }}
                                                </button>
                                            </form>
                                            <form method="post" action="{{ route('suite.room-bookings.reject', $b->id) }}">
                                                @csrf
                                                <button type="submit" class="button secondary" style="min-height:28px;padding:3px 9px;font-size:11px">Reject</button>
                                            </form>
                                        @elseif($b->status === 'Approved')
                                            <form method="post" action="{{ route('suite.room-bookings.reject', $b->id) }}">
                                                @csrf
                                                <button type="submit" class="button secondary" style="min-height:28px;padding:3px 9px;font-size:11px">Cancel</button>
                                            </form>
                                        @endif
                                        <form method="post" action="{{ route('suite.room-bookings.destroy', $b->id) }}" onsubmit="return confirm('Delete this room booking entry?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="button danger" style="min-height:28px;padding:3px 9px;font-size:11px">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canWrite ? 7 : 6 }}" class="empty">No room bookings or tickets matched your criteria.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if($canWrite)
        <section class="card" style="align-self:start">
            <header class="card-header">
                <div>
                    <h2>New Request</h2>
                    <small style="color:var(--muted)">Book a room or log a maintenance ticket</small>
                </div>
            </header>
            @if($rooms->isEmpty())
                <div class="card-body" style="text-align:center;padding:24px 16px">
                    <p style="color:var(--muted);margin:0 0 12px">No rooms configured for this school yet.</p>
                    <a href="{{ route('erp.index', 'rooms') }}" class="button btn-cyan">Add Room First</a>
                </div>
            @else
                <form method="post" action="{{ route('suite.room-bookings.store') }}" class="card-body">
                    @csrf
                    <div class="form-grid" style="grid-template-columns:1fr">
                        <label>Room *
                            <select name="room_id" required>
                                @foreach($rooms as $rm)
                                    <option value="{{ $rm->id }}" @selected((int) old('room_id', $roomId) === (int) $rm->id)>
                                        {{ $rm->name }}{{ ($rm->status ?? '') === 'Maintenance' ? ' (Maintenance)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <label>Type
                            <select name="booking_type">
                                @foreach(['Booking', 'Maintenance'] as $bt)
                                    <option value="{{ $bt }}" @selected(old('booking_type') === $bt)>{{ $bt }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Requested By *
                            <input type="text" name="requested_by" required value="{{ old('requested_by') }}" placeholder="e.g. Prof. Sharma">
                        </label>
                        <label>Purpose / Issue *
                            <input type="text" name="purpose" required value="{{ old('purpose') }}" placeholder="e.g. Parent Orientation / AC Repair">
                        </label>
                        <label>Date *
                            <input type="date" name="booking_date" required value="{{ old('booking_date', now()->toDateString()) }}">
                        </label>
                        <label>Time Slot *
                            <input type="text" name="time_slot" id="rb-time-slot" required value="{{ old('time_slot', '10:00 - 11:00') }}">
                        </label>
                        <div style="display:flex;flex-wrap:wrap;gap:6px">
                            @foreach(['09:00 - 10:00', '10:00 - 11:00', '11:00 - 12:00', '14:00 - 15:00'] as $slot)
                                <button type="button" class="rb-slot-chip" onclick="document.getElementById('rb-time-slot').value='{{ $slot }}'">{{ $slot }}</button>
                            @endforeach
                        </div>
                    </div>
                    <button type="submit" class="button btn-cyan" style="width:100%">Submit Request</button>
                </form>
            @endif
        </section>
    @endif
</div>

<style>
.rb-kpi-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px}
.rb-kpi-label{font-weight:700;letter-spacing:.04em}
.rb-kpi-value{font-size:20px;margin-top:4px;display:block}
.rb-cards-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px}
.rb-dir-card{text-decoration:none;transition:border-color .15s ease,transform .15s ease}
.rb-dir-card:hover{border-color:#0284c7;transform:translateY(-1px)}
.rb-dir-card.is-selected{border-color:#0284c7;box-shadow:0 0 0 2px color-mix(in srgb,#0284c7 20%,transparent)}
.rb-filter-label{display:block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--muted);margin-bottom:4px}
.rb-input{width:100%;border:1px solid var(--line);border-radius:7px;padding:7px 10px;background:var(--panel);color:var(--ink);font:inherit}
.rb-slot-chip{border:1px solid var(--line);background:var(--panel);color:var(--ink);border-radius:999px;padding:3px 9px;font-size:11px;cursor:pointer}
.rb-slot-chip:hover{border-color:#0284c7;color:#0284c7}
@media(max-width:1024px){.rb-kpi-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
@endsection
