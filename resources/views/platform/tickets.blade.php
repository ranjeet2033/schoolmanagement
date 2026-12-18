@extends('erp.layout')
@section('title', 'Support Tickets')
@section('content')
<div class="page-heading">
    <div><h1>Support Tickets</h1><p>Track and resolve school support requests.</p></div>
</div>

<div class="grid-sidebar">
    <section class="card">
        <header class="card-header"><div><h2>Tickets Queue</h2></div></header>
        <div class="card-body" style="display:grid;gap:14px">
            @forelse($tickets as $ticket)
                <div style="border:1px solid var(--line);border-radius:10px;padding:14px">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:6px">
                        <strong>#{{ $ticket->id }} · {{ $ticket->subject }}</strong>
                        <div class="row-actions">
                            <span class="badge {{ $ticket->priority === 'High' || $ticket->priority === 'Urgent' ? 'rose' : 'amber' }}">{{ $ticket->priority }}</span>
                            <span class="status {{ $ticket->status === 'Resolved' || $ticket->status === 'Closed' ? 'active' : 'pending' }}">{{ $ticket->status }}</span>
                        </div>
                    </div>
                    <small style="color:var(--muted);display:block;margin-bottom:8px">{{ $ticket->school_name ?? 'Platform' }} · Assigned: {{ $ticket->assigned_to ?? 'Unassigned' }}</small>
                    <p style="margin-bottom:10px">{{ $ticket->message }}</p>
                    @if($ticket->reply)
                        <div style="background:#f0fdf4;padding:8px 10px;border-radius:6px;font-size:12px;margin-bottom:10px"><strong>Reply:</strong> {{ $ticket->reply }}</div>
                    @endif
                    <form method="post" action="{{ route('platform.tickets.reply', $ticket->id) }}" style="display:flex;gap:8px;flex-wrap:wrap">
                        @csrf
                        <select name="status" style="border:1px solid var(--line);border-radius:7px;padding:6px 8px">
                            @foreach(['Open', 'In Progress', 'Resolved', 'Closed'] as $st)
                                <option @selected($ticket->status === $st)>{{ $st }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="reply" placeholder="Write a response..." required style="flex:1;min-width:180px;border:1px solid var(--line);border-radius:7px;padding:6px 10px">
                        <button type="submit" class="button primary" style="min-height:32px;padding:4px 12px">Update</button>
                    </form>
                </div>
            @empty
                <p class="empty">No support tickets in queue.</p>
            @endforelse
        </div>
    </section>

    <section class="card" style="align-self:start">
        <header class="card-header"><div><h2>New Ticket</h2></div></header>
        <form method="post" action="{{ route('platform.tickets.save') }}" class="card-body">
            @csrf
            <div class="form-grid" style="grid-template-columns:1fr">
                <label>School
                    <select name="school_id">
                        <option value="">Platform General</option>
                        @foreach($schools as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Subject *<input type="text" name="subject" required></label>
                <label>Priority<select name="priority"><option>Low</option><option selected>Medium</option><option>High</option><option>Urgent</option></select></label>
                <label>Message *<textarea name="message" rows="3" required></textarea></label>
            </div>
            <button type="submit" class="button primary" style="width:100%">Create Ticket</button>
        </form>
    </section>
</div>
@endsection
