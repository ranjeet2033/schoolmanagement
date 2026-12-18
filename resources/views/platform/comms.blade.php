@extends('erp.layout')
@section('title', 'Comms Wallet')
@section('content')
<div class="page-heading">
    <div><h1>Comms Wallet</h1><p>Manage SMS, WhatsApp, and Email credits across schools.</p></div>
</div>

<div class="grid-sidebar">
    <div>
        <div class="kpi-solid teal" style="margin-bottom:16px">
            <small>Total Platform Credit Balance</small>
            <strong>{{ number_format($balanceCredits) }} Credits</strong>
        </div>

        <section class="card">
            <header class="card-header"><div><h2>Credit Ledger</h2></div></header>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>School</th><th>Channel</th><th>Type</th><th>Credits</th><th>Amount</th><th>Description</th></tr></thead>
                    <tbody>
                        @forelse($transactions as $tx)
                            <tr>
                                <td>{{ $tx->school_name ?? 'Platform Pool' }}</td>
                                <td><span class="badge cyan">{{ $tx->channel }}</span></td>
                                <td><span class="status {{ $tx->type === 'Credit' ? 'active' : 'pending' }}">{{ $tx->type }}</span></td>
                                <td><strong>{{ number_format($tx->credits) }}</strong></td>
                                <td>₹{{ number_format($tx->amount, 2) }}</td>
                                <td>{{ $tx->description }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty">No transactions yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="card" style="align-self:start">
        <header class="card-header"><div><h2>Top Up Credits</h2></div></header>
        <form method="post" action="{{ route('platform.comms.topup') }}" class="card-body">
            @csrf
            <div class="form-grid" style="grid-template-columns:1fr">
                <label>School (optional)
                    <select name="school_id">
                        <option value="">Platform Pool</option>
                        @foreach($schools as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Channel<select name="channel"><option>SMS</option><option>WhatsApp</option><option>Email</option></select></label>
                <label>Credits *<input type="number" name="credits" required min="100" value="5000"></label>
                <label>Amount (₹) *<input type="number" step="0.01" name="amount" required min="0" value="750"></label>
                <label>Description *<input type="text" name="description" required value="Credit top-up"></label>
            </div>
            <button type="submit" class="button primary" style="width:100%">Add Credits</button>
        </form>
    </section>
</div>
@endsection
