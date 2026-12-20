@extends('erp.layout')
@section('title', 'Alumni Reunions & RSVP')
@section('content')
<div class="page-heading">
    <div><h1>Alumni Reunions &amp; Check-in Desk</h1><p>Shareable public RSVP links (no login required), waitlist &amp; event passes.</p></div>
    <div class="heading-actions"><a href="{{ route('erp.index', 'alumni') }}" class="button secondary">← Alumni Register</a></div>
</div>

<div class="grid-sidebar">
    <div style="display:grid;gap:16px">
        <section class="card">
            <header class="card-header"><div><h2>Reunion Events</h2></div></header>
            <div class="table-wrap">
                <table><thead><tr><th>Event</th><th>School</th><th>Date</th><th>Venue</th><th>Public RSVP Link</th></tr></thead><tbody>
                    @forelse($events as $ev)
                        <tr>
                            <td><strong>{{ $ev->title }}</strong></td>
                            <td>{{ $ev->school_name }}</td>
                            <td>{{ $ev->event_date }}</td>
                            <td>{{ $ev->venue }}</td>
                            <td><a href="{{ route('public.rsvp', $ev->slug) }}" target="_blank" class="text-link">Open RSVP Page ↗</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">No reunion events created yet.</td></tr>
                    @endforelse
                </tbody></table>
            </div>
        </section>

        <section class="card">
            <header class="card-header"><div><h2>RSVP &amp; Check-in Desk</h2></div></header>
            <div class="table-wrap">
                <table><thead><tr><th>Pass</th><th>Name</th><th>Event</th><th>Batch</th><th>Status</th><th>Action</th></tr></thead><tbody>
                    @forelse($rsvps as $r)
                        <tr>
                            <td><code>{{ $r->pass_code }}</code></td>
                            <td><strong>{{ $r->name }}</strong></td>
                            <td>{{ $r->event_title }}</td>
                            <td>{{ $r->graduation_year }}</td>
                            <td><span class="badge {{ $r->status === 'Checked In' ? 'green' : ($r->status === 'Waitlist' ? 'amber' : 'cyan') }}">{{ $r->status }}</span></td>
                            <td>
                                @if($r->status === 'Confirmed')
                                    <form method="post" action="{{ route('suite.reunions.checkin', $r->id) }}">@csrf
                                        <button type="submit" class="button primary" style="min-height:28px;padding:3px 9px;font-size:11px">Check In</button>
                                    </form>
                                @elseif($r->status === 'Checked In') ✓
                                @else <span style="color:var(--muted);font-size:11px">Waitlisted</span> @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">No RSVPs yet.</td></tr>
                    @endforelse
                </tbody></table>
            </div>
        </section>
    </div>

    <section class="card" style="align-self:start">
        <header class="card-header"><div><h2>Create Reunion</h2></div></header>
        <form method="post" action="{{ route('suite.reunions.store') }}" class="card-body">
            @csrf
            <div class="form-grid" style="grid-template-columns:1fr">
                <label>School *<select name="school_id" required>@foreach($schools as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></label>
                <label>Event Title *<input type="text" name="title" required placeholder="e.g. Silver Jubilee Meet"></label>
                <label>Date *<input type="date" name="event_date" required value="{{ now()->addMonth()->toDateString() }}"></label>
                <label>Venue *<input type="text" name="venue" required placeholder="Main Auditorium"></label>
                <label>Capacity *<input type="number" name="capacity" required min="1" value="150"></label>
            </div>
            <button type="submit" class="button btn-orange" style="width:100%">Create Event</button>
        </form>
    </section>
</div>
@endsection
