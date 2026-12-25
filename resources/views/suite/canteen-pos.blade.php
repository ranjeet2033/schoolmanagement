@extends('erp.layout')
@section('title', 'Canteen POS & Cashless Campus')
@section('content')
@php $canWrite = auth()->user()->hasPermission('records.write'); @endphp
<div class="page-heading">
    <div>
        <div class="eyebrow">Operations &amp; Cashless POS</div>
        <h1>Canteen POS &amp; Cashless Campus</h1>
        <p>Scan student ID, pick menu items, deduct from Campus Wallet, top up balances, and track daily Z-Report.</p>
    </div>
    <div class="heading-actions">
        <span class="badge green">Today's Z-Report: ₹{{ number_format($zTotal, 2) }}</span>
        <a href="{{ route('erp.index', 'canteen_wallets') }}" class="button secondary">Manage Wallets</a>
    </div>
</div>

<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:#059669;font-weight:700">TODAY'S Z-REPORT</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">₹{{ number_format($zTotal, 2) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">ACTIVE WALLETS</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($wallets->where('status', 'Active')->count()) }}</strong></div>
    <div class="card card-body"><small style="color:#0891b2;font-weight:700">TOTAL WALLET BALANCE</small><strong style="font-size:20px;color:#0891b2;margin-top:4px;display:block">₹{{ number_format((float) $wallets->sum('balance'), 2) }}</strong></div>
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">MENU ITEMS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format(count($menuItems ?? [])) }}</strong></div>
</div>

<div class="grid-sidebar" style="margin-bottom:16px">
    <section class="card">
        <header class="card-header">
            <div><h2>Counter Billing</h2><p>Atomic Campus Wallet, Cash, or UPI settlement</p></div>
            <span class="badge cyan">{{ $wallets->where('status', 'Active')->count() }} Active Wallets</span>
        </header>
        @if($canWrite)
        <form method="post" action="{{ route('suite.canteen.charge') }}" class="card-body">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
            @if(!empty($menuItems) && $menuItems->isNotEmpty())
                <div style="margin-bottom:12px">
                    <small style="display:block;font-weight:700;color:var(--muted);margin-bottom:6px">Quick Menu Items (click to add)</small>
                    <div style="display:flex;gap:6px;flex-wrap:wrap">
                        @foreach($menuItems as $item)
                            <button type="button" class="button secondary" style="min-height:30px;padding:4px 10px;font-size:12px"
                                data-pos-item="{{ $item->name }}" data-pos-price="{{ (float) $item->price }}">
                                + {{ $item->name }} (₹{{ number_format((float) $item->price, 0) }})
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
            <div class="form-grid" style="grid-template-columns:1fr 1fr">
                <label style="grid-column:1/-1">Student / Wallet *
                    <select name="student_id" required>
                        <option value="">Select student wallet...</option>
                        @foreach($wallets as $w)
                            <option value="{{ $w->student_id }}">{{ $w->student_name }} ({{ $w->admission }}) — ₹{{ number_format((float) $w->balance, 2) }} [{{ $w->status }}]</option>
                        @endforeach
                    </select>
                </label>
                <label style="grid-column:1/-1">Items Summary *<input type="text" id="pos-items-input" name="items_summary" required placeholder="e.g. Veg Sandwich + Juice"></label>
                <label>Amount (₹) *<input type="number" id="pos-amount-input" step="0.01" name="total_amount" required min="1"></label>
                <label>Payment Mode<select name="payment_mode"><option value="Campus Wallet">Campus Wallet</option><option value="Cash">Cash</option><option value="UPI">UPI</option></select></label>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <button type="submit" class="button btn-orange">Charge &amp; Record Order</button>
                <button type="button" class="button secondary" onclick="document.getElementById('pos-items-input').value='';document.getElementById('pos-amount-input').value='';">Clear Cart</button>
            </div>
        </form>
        @else
            <div class="card-body"><p class="empty">Read-only access — billing requires write permission.</p></div>
        @endif
    </section>

    <section class="card">
        <header class="card-header"><div><h2>Recent Orders</h2><p>Latest 20 counter transactions</p></div></header>
        <div class="table-wrap">
            <table><thead><tr><th>Student</th><th>Items</th><th>Amount</th><th>Mode</th></tr></thead><tbody>
                @forelse($orders as $o)
                    <tr><td>{{ $o->student_name ?? 'Walk-in' }}</td><td>{{ $o->items_summary }}</td><td><strong>₹{{ number_format((float) $o->total_amount, 2) }}</strong></td><td><span class="badge cyan">{{ $o->payment_mode }}</span></td></tr>
                @empty
                    <tr><td colspan="4" class="empty">No canteen orders yet.</td></tr>
                @endforelse
            </tbody></table>
        </div>
    </section>
</div>

<div class="grid-2">
    <section class="card">
        <header class="card-header"><div><h2>Wallet Top-Up</h2><p>Recharge an active student Campus Wallet</p></div></header>
        @if($canWrite)
        <form method="post" action="{{ route('suite.canteen.topup') }}" class="card-body">
            @csrf
            <div class="form-grid" style="grid-template-columns:1fr 160px">
                <label>Student Wallet *
                    <select name="wallet_id" required>
                        <option value="">Select wallet...</option>
                        @foreach($wallets->where('status', 'Active') as $w)
                            <option value="{{ $w->id }}">{{ $w->student_name }} ({{ $w->admission }}) — ₹{{ number_format((float) $w->balance, 2) }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Top-Up (₹) *<input type="number" name="amount" step="0.01" min="1" required placeholder="500"></label>
            </div>
            <button type="submit" class="button primary">Add Balance</button>
        </form>
        @else
            <div class="card-body"><p class="empty">Write permission required.</p></div>
        @endif
    </section>

    <section class="card">
        <header class="card-header"><div><h2>Menu Items</h2><p>{{ count($menuItems ?? []) }} items configured</p></div></header>
        @if($canWrite)
        <form method="post" action="{{ route('suite.canteen.items.store') }}" class="card-body" style="border-bottom:1px solid var(--line)">
            @csrf
            <div class="form-grid" style="grid-template-columns:repeat(auto-fit,minmax(130px,1fr))">
                @if(isset($schools) && $schools->count() > 1)
                    <label>School *
                        <select name="school_id" required>
                            @foreach($schools as $sch)
                                <option value="{{ $sch->id }}">{{ $sch->name }}</option>
                            @endforeach
                        </select>
                    </label>
                @elseif(isset($schools) && $schools->isNotEmpty())
                    <input type="hidden" name="school_id" value="{{ $schools->first()->id }}">
                @endif
                <label>Item Name *<input type="text" name="name" required placeholder="Veg Thali"></label>
                <label>Price (₹) *<input type="number" name="price" step="0.01" min="1" required placeholder="60"></label>
                <label>Stock *<input type="number" name="stock" min="0" required value="50"></label>
            </div>
            <button type="submit" class="button secondary">Add Menu Item</button>
        </form>
        @endif
        <div class="table-wrap">
            <table><thead><tr><th>Item</th><th>Price</th><th>Stock</th></tr></thead><tbody>
                @forelse($menuItems ?? [] as $mi)
                    <tr><td><strong>{{ $mi->name }}</strong></td><td>₹{{ number_format((float) $mi->price, 2) }}</td><td><span class="badge {{ (int) $mi->stock > 0 ? 'green' : 'rose' }}">{{ $mi->stock }}</span></td></tr>
                @empty
                    <tr><td colspan="3" class="empty">No menu items added yet.</td></tr>
                @endforelse
            </tbody></table>
        </div>
    </section>
</div>

<script>
document.querySelectorAll('[data-pos-item]').forEach(btn => {
    btn.addEventListener('click', () => {
        const itemsEl = document.getElementById('pos-items-input');
        const amtEl = document.getElementById('pos-amount-input');
        const name = btn.dataset.posItem || '';
        const price = parseFloat(btn.dataset.posPrice || '0');
        if (itemsEl) {
            itemsEl.value = itemsEl.value.trim() ? (itemsEl.value.trim() + ' + ' + name) : name;
        }
        if (amtEl && !Number.isNaN(price)) {
            const cur = parseFloat(amtEl.value || '0') || 0;
            amtEl.value = (cur + price).toFixed(2);
        }
    });
});
</script>
@endsection
