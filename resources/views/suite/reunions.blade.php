@extends('erp.layout')
@section('title', 'Alumni Reunions & RSVP')
@section('content')
@php
    $u = auth()->user();
    $canWrite = $u && $u->hasPermission('records.write');
    $exportParams = array_filter([
        'event_id' => $eventId,
        'status' => $status,
        'q' => $search,
        'export' => 'csv',
    ], fn ($v) => $v !== null && $v !== '');
@endphp

<div class="page-heading">
    <div>
        <h1>Alumni Reunions &amp; Check-in Desk</h1>
        <p>Shareable public RSVP links (no login required), capacity waitlist, and event check-in passes.</p>
    </div>
    <div class="heading-actions">
        <a href="{{ route('suite.reunions', $exportParams) }}" class="button secondary">Export RSVPs CSV</a>
        <a href="{{ route('erp.index', 'alumni') }}" class="button secondary">&larr; Alumni Register</a>
    </div>
</div>

@if(session('status'))
    <div class="flash ok" style="margin-bottom:14px">{{ session('status') }}</div>
@endif
@if($errors->any())
    <div class="flash err" style="margin-bottom:14px">{{ $errors->first() }}</div>
@endif

<section class="reunion-kpi-grid" style="margin-bottom:16px">
    <div class="card card-body">
        <small class="reunion-kpi-label" style="color:#0284c7">REUNION EVENTS</small>
        <strong class="reunion-kpi-value">{{ number_format($summary['total_events']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="reunion-kpi-label" style="color:#7c3aed">TOTAL RSVPS</small>
        <strong class="reunion-kpi-value" style="color:#7c3aed">{{ number_format($summary['total_rsvps']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="reunion-kpi-label" style="color:#0891b2">CONFIRMED</small>
        <strong class="reunion-kpi-value" style="color:#0891b2">{{ number_format($summary['confirmed']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="reunion-kpi-label" style="color:#059669">CHECKED IN</small>
        <strong class="reunion-kpi-value" style="color:#059669">{{ number_format($summary['checked_in']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="reunion-kpi-label" style="color:#d97706">WAITLISTED</small>
        <strong class="reunion-kpi-value" style="color:#d97706">{{ number_format($summary['waitlist']) }}</strong>
    </div>
</section>

<div class="{{ $canWrite ? 'grid-sidebar' : '' }}">
    <div style="display:grid;gap:16px">
        <section class="card">
            <header class="card-header">
                <div>
                    <h2>Reunion Events</h2>
                    <small style="color:var(--muted)">Public RSVP pages work without login</small>
                </div>
            </header>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Event</th>
                            <th>Date &amp; Venue</th>
                            <th>Capacity</th>
                            <th>Public RSVP Link</th>
                            @if($canWrite)
                                <th>Action</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($events as $ev)
                            @php
                                $rsvpUrl = route('public.rsvp', $ev->slug);
                                $pct = $ev->capacity > 0 ? min(100, (int) round(($ev->occupied_count / $ev->capacity) * 100)) : 0;
                            @endphp
                            <tr>
                                <td>
                                    <strong>{{ $ev->title }}</strong>
                                    <div style="font-size:11px;color:var(--muted)">{{ $ev->school_name }}</div>
                                </td>
                                <td>
                                    <div>{{ $ev->event_date }}</div>
                                    <div style="font-size:11px;color:var(--muted)">{{ $ev->venue }}</div>
                                </td>
                                <td>
                                    <div style="font-size:12px;font-weight:700">{{ $ev->occupied_count }} / {{ $ev->capacity }}</div>
                                    <div style="height:5px;background:var(--line);border-radius:999px;overflow:hidden;margin:4px 0;max-width:110px">
                                        <div style="height:100%;width:{{ $pct }}%;background:{{ $pct >= 100 ? '#d97706' : '#059669' }}"></div>
                                    </div>
                                    <div style="font-size:11px;color:var(--muted)">
                                        {{ $ev->checked_in_count }} checked in{{ $ev->waitlist_count > 0 ? ' · ' . $ev->waitlist_count . ' waitlist' : '' }}
                                    </div>
                                </td>
                                <td>
                                    <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap">
                                        <a href="{{ $rsvpUrl }}" target="_blank" rel="noopener" class="text-link">Open RSVP &nearr;</a>
                                        <button type="button" class="button secondary" style="min-height:26px;padding:2px 8px;font-size:11px"
                                            onclick="navigator.clipboard?.writeText('{{ $rsvpUrl }}');this.textContent='Copied';setTimeout(()=>this.textContent='Copy',1500);">Copy</button>
                                    </div>
                                </td>
                                @if($canWrite)
                                    <td>
                                        <form method="post" action="{{ route('suite.reunions.destroy', $ev->id) }}" onsubmit="return confirm('Delete reunion event and all its RSVPs?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="button danger" style="min-height:28px;padding:3px 9px;font-size:11px">Delete</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canWrite ? 5 : 4 }}" class="empty">No reunion events created yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <header class="card-header">
                <div>
                    <h2>RSVP &amp; Check-in Desk</h2>
                    <small style="color:var(--muted)">Showing {{ $rsvps->count() }} {{ \Illuminate\Support\Str::plural('RSVP', $rsvps->count()) }}</small>
                </div>
            </header>
            <div class="card-body" style="border-bottom:1px solid var(--line)">
                <form method="get" action="{{ route('suite.reunions') }}" style="display:flex;flex-wrap:wrap;gap:10px;align-items:end">
                    <label style="flex:1;min-width:160px">
                        <span class="reunion-filter-label">Event</span>
                        <select name="event_id" class="reunion-input">
                            <option value="">All Events</option>
                            @foreach($events as $ev)
                                <option value="{{ $ev->id }}" @selected($eventId === (int) $ev->id)>{{ $ev->title }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label style="min-width:140px">
                        <span class="reunion-filter-label">Status</span>
                        <select name="status" class="reunion-input">
                            <option value="">All Statuses</option>
                            @foreach(['Confirmed', 'Checked In', 'Waitlist'] as $st)
                                <option value="{{ $st }}" @selected($status === $st)>{{ $st }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label style="flex:1.3;min-width:180px">
                        <span class="reunion-filter-label">Search</span>
                        <input type="text" name="q" value="{{ $search }}" placeholder="Pass code, name, email, batch..." class="reunion-input">
                    </label>
                    <div style="display:flex;gap:8px">
                        <button type="submit" class="button btn-cyan">Filter</button>
                        @if($eventId || $status !== '' || $search !== '')
                            <a href="{{ route('suite.reunions') }}" class="button secondary">Reset</a>
                        @endif
                    </div>
                </form>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Pass</th>
                            <th>Alumnus</th>
                            <th>Event</th>
                            <th>Batch</th>
                            <th>Status</th>
                            @if($canWrite)
                                <th>Action</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rsvps as $r)
                            <tr>
                                <td><code>{{ $r->pass_code }}</code></td>
                                <td>
                                    <strong>{{ $r->name }}</strong>
                                    <div style="font-size:11px;color:var(--muted)">{{ $r->email }}</div>
                                </td>
                                <td>{{ $r->event_title }}</td>
                                <td>{{ $r->graduation_year }}</td>
                                <td>
                                    <span class="badge {{ $r->status === 'Checked In' ? 'green' : ($r->status === 'Waitlist' ? 'amber' : 'cyan') }}">
                                        {{ $r->status }}
                                    </span>
                                </td>
                                @if($canWrite)
                                    <td>
                                        <div class="row-actions" style="gap:6px">
                                            @if($r->status === 'Confirmed')
                                                <form method="post" action="{{ route('suite.reunions.checkin', $r->id) }}">
                                                    @csrf
                                                    <button type="submit" class="button primary" style="min-height:28px;padding:3px 9px;font-size:11px">Check In</button>
                                                </form>
                                            @elseif($r->status === 'Waitlist')
                                                <form method="post" action="{{ route('suite.reunions.promote', $r->id) }}">
                                                    @csrf
                                                    <button type="submit" class="button secondary" style="min-height:28px;padding:3px 9px;font-size:11px">Promote</button>
                                                </form>
                                            @endif
                                            <form method="post" action="{{ route('suite.reunions.rsvp.destroy', $r->id) }}" onsubmit="return confirm('Delete RSVP {{ $r->pass_code }}?')">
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
                                <td colspan="{{ $canWrite ? 6 : 5 }}" class="empty">No RSVPs matched your criteria.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    @if($canWrite)
        <section class="card" style="align-self:start">
            <header class="card-header">
                <div>
                    <h2>Create Reunion</h2>
                    <small style="color:var(--muted)">Generates a public RSVP page automatically</small>
                </div>
            </header>
            <form method="post" action="{{ route('suite.reunions.store') }}" class="card-body">
                @csrf
                <div class="form-grid" style="grid-template-columns:1fr">
                    <label>School *
                        <select name="school_id" required>
                            @foreach($schools as $s)
                                <option value="{{ $s->id }}" @selected((int) old('school_id') === (int) $s->id)>{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Event Title *
                        <input type="text" name="title" required value="{{ old('title') }}" placeholder="e.g. Silver Jubilee Meet">
                    </label>
                    <label>Date *
                        <input type="date" name="event_date" required value="{{ old('event_date', now()->addMonth()->toDateString()) }}">
                    </label>
                    <label>Venue *
                        <input type="text" name="venue" required value="{{ old('venue') }}" placeholder="Main Auditorium">
                    </label>
                    <label>Capacity *
                        <input type="number" name="capacity" required min="1" value="{{ old('capacity', 150) }}">
                    </label>
                </div>
                <button type="submit" class="button btn-orange" style="width:100%">Create Event</button>
            </form>
        </section>
    @endif
</div>

<style>
.reunion-kpi-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px}
.reunion-kpi-label{font-weight:700;letter-spacing:.04em}
.reunion-kpi-value{font-size:20px;margin-top:4px;display:block}
.reunion-filter-label{display:block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--muted);margin-bottom:4px}
.reunion-input{width:100%;border:1px solid var(--line);border-radius:7px;padding:7px 10px;background:var(--panel);color:var(--ink);font:inherit}
@media(max-width:1024px){.reunion-kpi-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
@endsection
