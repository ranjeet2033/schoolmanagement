@extends('erp.layout')
@section('title', 'Canteen POS & Cashless Campus')
@section('content')
<div class="page-heading">
    <div><h1>Canteen POS &amp; Cashless Campus</h1><p>Scan student ID, deduct from Campus Wallet, and track daily Z-Report.</p></div>
    <div class="heading-actions"><a href="{{ route('erp.index', 'canteen_wallets') }}" class="button secondary">Manage Wallets</a></div>
</div>

<div class="grid-sidebar">
    <section class="card">
        <header class="card-header"><div><h2>Counter Billing</h2></div><span class="badge green">Today's Z-Report: ₹{{ number_format($zTotal, 2) }}</span></header>
        <form method="post" action="{{ route('suite.canteen.charge') }}" class="card-body">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
            <div class="form-grid" style="grid-template-columns:1fr 1fr">
                <label style="grid-column:1/-1">Student / Wallet *
                    <select name="student_id" required>
                        @foreach($wallets as $w)
                            <option value="{{ $w->student_id }}">{{ $w->student_name }} ({{ $w->admission }}) — Balance: ₹{{ number_format($w->balance, 2) }}</option>
                        @endforeach
                    </select>
                </label>
                <label style="grid-column:1/-1">Items Summary *<input type="text" name="items_summary" required placeholder="e.g. Veg Sandwich + Juice"></label>
                <label>Amount (₹) *<input type="number" step="0.01" name="total_amount" required min="1"></label>
                <label>Payment Mode<select name="payment_mode"><option>Campus Wallet</option><option>Cash</option><option>UPI</option></select></label>
            </div>
            <button type="submit" class="button btn-orange">Charge &amp; Print Receipt</button>
        </form>
    </section>

    <section class="card">
        <header class="card-header"><div><h2>Recent Orders</h2></div></header>
        <div class="table-wrap">
            <table><thead><tr><th>Student</th><th>Items</th><th>Amount</th><th>Mode</th></tr></thead><tbody>
                @forelse($orders as $o)
                    <tr><td>{{ $o->student_name ?? 'Walk-in' }}</td><td>{{ $o->items_summary }}</td><td><strong>₹{{ number_format($o->total_amount, 2) }}</strong></td><td><span class="badge cyan">{{ $o->payment_mode }}</span></td></tr>
                @empty
                    <tr><td colspan="4" class="empty">No canteen orders yet.</td></tr>
                @endforelse
            </tbody></table>
        </div>
    </section>
</div>
@endsection
