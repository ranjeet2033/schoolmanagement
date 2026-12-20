@extends('erp.layout')
@section('title', 'Platform Billing')
@section('content')
<div class="subnav-pills">
    @foreach(['invoices' => 'Invoices', 'payments' => 'Payments Received', 'orders' => 'Online Orders', 'reports' => 'Reports', 'presets' => 'Invoice Presets'] as $sub => $label)
        <a class="subnav-pill {{ $subTab === $sub ? 'active' : '' }}" href="{{ route('platform.billing', ['section' => $sub]) }}">{{ $label }}</a>
    @endforeach
</div>

<div class="grid-3">
    <div class="stat-mini">
        <small>Outstanding</small>
        <strong>₹{{ number_format($totals['outstanding'], 2) }}</strong>
        <span>Owed on issued invoices</span>
    </div>
    <div class="stat-mini">
        <small>Overdue</small>
        <strong style="color:#dc2626">₹{{ number_format($totals['overdue'], 2) }}</strong>
        <span>Past the due date</span>
    </div>
    <div class="stat-mini">
        <small>Collected This Month</small>
        <strong style="color:#16a34a">₹{{ number_format($totals['collected_month'], 2) }}</strong>
        <span>Payments recorded against invoices</span>
    </div>
</div>

@if($subTab === 'payments')
    <section class="card">
        <header class="card-header">
            <div><h2>Payments Received</h2><p>All settled and partially paid platform invoices.</p></div>
        </header>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>#</th><th>Invoice</th><th>School</th><th>Method</th><th>Paid On</th><th>Total</th><th>Received</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    @forelse($payments as $idx => $pay)
                        @php $rec = $pay->status === 'Paid' ? $pay->total_amount : ($pay->paid_amount ?? 0); @endphp
                        <tr>
                            <td>{{ $payments->firstItem() + $idx }}</td>
                            <td><strong>{{ $pay->invoice_number }}</strong></td>
                            <td><a class="text-link" href="{{ route('platform.schools.billing', $pay->school_id) }}">{{ $pay->school_name }}</a></td>
                            <td><span class="badge cyan">{{ $pay->payment_method ?? 'Bank transfer' }}</span></td>
                            <td>{{ $pay->paid_at ? \Illuminate\Support\Carbon::parse($pay->paid_at)->format('d M Y, h:i A') : '—' }}</td>
                            <td>₹{{ number_format($pay->total_amount, 2) }}</td>
                            <td class="price-green">₹{{ number_format($rec, 2) }}</td>
                            <td><a class="text-link" href="{{ route('platform.schools.billing', $pay->school_id) }}">View Billing →</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty">No payments recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $payments->links() }}</div>
    </section>

@elseif($subTab === 'orders')
    <section class="card">
        <header class="card-header">
            <div><h2>Online Orders</h2><p>Pending checkout &amp; subscription orders awaiting payment confirmation.</p></div>
        </header>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Order</th><th>Invoice #</th><th>School</th><th>Description</th><th>Method</th><th>Issued</th><th>Due</th><th>Amount</th><th>Action</th></tr>
                </thead>
                <tbody>
                    @forelse($onlineOrders as $ord)
                        <tr>
                            <td><strong>#{{ $ord->id }}</strong></td>
                            <td>{{ $ord->invoice_number }}</td>
                            <td><a class="text-link" href="{{ route('platform.schools.billing', $ord->school_id) }}">{{ $ord->school_name }}</a></td>
                            <td>{{ $ord->description }}</td>
                            <td><span class="badge gray">{{ $ord->payment_method ?? 'UpiQr' }}</span></td>
                            <td>{{ \Illuminate\Support\Carbon::parse($ord->issued_at)->format('d M Y') }}</td>
                            <td>{{ \Illuminate\Support\Carbon::parse($ord->due_at)->format('d M Y') }}</td>
                            <td><strong>₹{{ number_format(\App\Support\InvoiceBilling::balanceAmount($ord), 2) }}</strong></td>
                            <td>
                                <form method="post" action="{{ route('platform.schools.invoices.pay', [$ord->school_id, $ord->id]) }}">@csrf
                                    <button type="submit" class="button btn-orange" style="min-height:30px;padding:4px 12px;font-size:12px">Confirm &amp; Mark Paid</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="empty">No pending online orders.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $onlineOrders->links() }}</div>
    </section>

@elseif($subTab === 'reports')
    @php
        $totalBilled = (float) $schoolBreakdown->sum('billed');
        $totalCollected = (float) $schoolBreakdown->sum('collected');
        $collectionRate = $totalBilled > 0 ? round(($totalCollected / $totalBilled) * 100, 1) : 0;
    @endphp
    <div class="grid-3" style="margin-bottom:16px">
        <div class="stat-mini"><small>Total Billed</small><strong>₹{{ number_format($totalBilled, 2) }}</strong><span>All issued invoices</span></div>
        <div class="stat-mini"><small>Total Collected</small><strong style="color:#16a34a">₹{{ number_format($totalCollected, 2) }}</strong><span>Settled revenue</span></div>
        <div class="stat-mini"><small>Collection Rate</small><strong style="color:#0284c7">{{ $collectionRate }}%</strong><span>Paid vs total billed</span></div>
    </div>

    <section class="card">
        <header class="card-header">
            <div><h2>Revenue by School</h2><p>Per-school billing totals, collections, and outstanding balances.</p></div>
        </header>
        <div class="table-wrap">
            <table>
                <thead><tr><th>School</th><th>Invoices</th><th>Billed</th><th>Collected</th><th>Balance</th><th>Action</th></tr></thead>
                <tbody>
                    @forelse($schoolBreakdown as $row)
                        @php $bal = max(0, (float) $row->billed - (float) $row->collected); @endphp
                        <tr>
                            <td><strong>{{ $row->school_name }}</strong></td>
                            <td>{{ $row->invoice_count }}</td>
                            <td>₹{{ number_format($row->billed, 2) }}</td>
                            <td class="price-green">₹{{ number_format($row->collected, 2) }}</td>
                            <td style="color:{{ $bal > 0 ? '#dc2626' : 'var(--muted)' }};font-weight:700">₹{{ number_format($bal, 2) }}</td>
                            <td><a class="text-link" href="{{ route('platform.schools.billing', $row->school_id) }}">Open Billing →</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">No billing data available yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

@elseif($subTab === 'presets')
    <section class="card">
        <header class="card-header">
            <div><h2>Invoice Presets</h2><p>Default numbering, tax mode, and legal footer printed on platform invoices.</p></div>
        </header>
        <form method="post" action="{{ route('platform.billing.presets.save') }}" class="card-body">
            @csrf
            <div class="form-grid" style="grid-template-columns:repeat(3,1fr)">
                <label>Invoice Number Prefix *<input type="text" name="invoice_prefix" required value="{{ old('invoice_prefix', $presets['invoice_prefix'] ?? 'INV/26-27/') }}"></label>
                <label>Default Due Days *<input type="number" name="invoice_due_days" required min="1" max="365" value="{{ old('invoice_due_days', $presets['invoice_due_days'] ?? 15) }}"></label>
                <label>Default Tax Mode *
                    <select name="invoice_tax_mode">
                        @foreach(['No Tax', 'GST 18% Exclusive', 'GST 18% Inclusive'] as $tm)
                            <option value="{{ $tm }}" @selected(($presets['invoice_tax_mode'] ?? 'No Tax') === $tm)>{{ $tm }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Platform Legal Entity Name<input type="text" name="invoice_company_name" value="{{ old('invoice_company_name', $presets['invoice_company_name'] ?? 'JUST eCAMPUS Technologies Pvt. Ltd.') }}"></label>
                <label>Platform GSTIN / Tax ID<input type="text" name="invoice_tax_id" value="{{ old('invoice_tax_id', $presets['invoice_tax_id'] ?? '') }}" placeholder="e.g. 22AAAAA0000A1Z5"></label>
                <label style="grid-column:1/-1">Invoice Footer Note<textarea name="invoice_footer_note" rows="2" placeholder="Thank you for your business.">{{ old('invoice_footer_note', $presets['invoice_footer_note'] ?? 'Thank you for partnering with JUST eCAMPUS.') }}</textarea></label>
            </div>
            <div style="text-align:right;margin-top:12px">
                <button type="submit" class="button btn-cyan"><x-erp-icon name="check"/> Save Invoice Presets</button>
            </div>
        </form>
    </section>

@else
    @if($pendingOrders->isNotEmpty())
    <section class="card" style="margin-bottom:16px">
        <header class="card-header">
            <div><h2><x-erp-icon name="alert" style="color:#d97706;width:16px;height:16px"/> Paid orders that need an invoice</h2></div>
        </header>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Order</th><th>School</th><th>Paid via</th><th>Issued</th><th>Amount</th><th>Action</th></tr></thead>
                <tbody>
                    @foreach($pendingOrders as $ord)
                        <tr>
                            <td><strong>#{{ $ord->id }}</strong></td>
                            <td>{{ $ord->school_name }}</td>
                            <td>{{ $ord->payment_method ?? 'UpiQr' }}</td>
                            <td>{{ $ord->issued_at }}</td>
                            <td>₹{{ number_format($ord->total_amount, 2) }}</td>
                            <td>
                                <form method="post" action="{{ route('platform.schools.invoices.pay', [$ord->school_id, $ord->id]) }}">@csrf
                                    <button type="submit" class="button btn-orange" style="min-height:30px;padding:4px 12px;font-size:12px">Confirm &amp; Mark Paid</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
    @endif

    <section class="card">
        <header class="card-header">
            <div><h2>Invoices <small style="font-size:13px;color:var(--muted);font-weight:500">{{ $counts['all'] }} total</small></h2></div>
            <button type="button" class="button btn-orange" data-modal-open="platform-invoice-modal"><x-erp-icon name="plus"/> New Invoice</button>
        </header>

        <div class="tabs-bar">
            @foreach(['all' => 'All', 'Draft' => 'Drafts', 'Pending' => 'Unpaid', 'Overdue' => 'Overdue', 'Paid' => 'Paid', 'Cancelled' => 'Cancelled'] as $k => $lbl)
                <a class="tab-link {{ $statusTab === $k ? 'active' : '' }}" href="{{ route('platform.billing', array_filter(['section' => $subTab, 'status' => $k, 'q' => request('q')])) }}">
                    {{ $lbl }} <span class="tab-count">{{ $counts[$k] ?? 0 }}</span>
                </a>
            @endforeach
        </div>

        <form method="get" action="{{ route('platform.billing') }}" class="record-filters" style="justify-content:space-between">
            <input type="hidden" name="section" value="{{ $subTab }}">
            <input type="hidden" name="status" value="{{ $statusTab }}">
            <label class="hub-search" style="max-width:none;flex:1;min-width:220px">
                <x-erp-icon name="search"/><input type="search" name="q" value="{{ request('q') }}" placeholder="Invoice number or school...">
            </label>
            <div class="row-actions">
                <select name="sort"><option value="latest">Sort: Latest</option><option value="amount" @selected(request('sort') === 'amount')>Highest Amount</option></select>
                <button type="submit" class="button btn-cyan">Search</button>
            </div>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>#</th><th>Invoice</th><th>School</th><th>Issued</th><th>Due</th><th>Total</th><th>Balance</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    @forelse($invoices as $idx => $inv)
                        @php
                            $balance = \App\Support\InvoiceBilling::balanceAmount($inv);
                            $isOverdue = !in_array($inv->status, ['Paid', 'Cancelled'], true) && $inv->due_at < now()->toDateString();
                        @endphp
                        <tr>
                            <td>{{ $invoices->firstItem() + $idx }}</td>
                            <td><strong>{{ $inv->invoice_number }}</strong></td>
                            <td><a class="text-link" href="{{ route('platform.schools.billing', $inv->school_id) }}">{{ $inv->school_name }}</a></td>
                            <td>{{ \Illuminate\Support\Carbon::parse($inv->issued_at)->format('d M Y') }}</td>
                            <td style="{{ $isOverdue ? 'color:#dc2626;font-weight:700' : '' }}">{{ \Illuminate\Support\Carbon::parse($inv->due_at)->format('d M Y') }}</td>
                            <td><strong>₹{{ number_format($inv->total_amount, 2) }}</strong></td>
                            <td><strong>₹{{ number_format($balance, 2) }}</strong></td>
                            <td>
                                @if($isOverdue)
                                    <span class="badge rose">Overdue</span>
                                @elseif($inv->status === 'Paid')
                                    <span class="badge green">Paid</span>
                                @elseif($inv->status === 'Partial')
                                    <span class="badge amber">Partial</span>
                                @elseif($inv->status === 'Cancelled')
                                    <span class="badge gray">Cancelled</span>
                                @else
                                    <span class="badge cyan">Unpaid</span>
                                @endif
                            </td>
                            <td>
                                <div class="dropdown" data-dropdown>
                                    <button type="button" class="button btn-cyan" style="padding:6px 12px;min-height:32px;font-size:12px" data-dropdown-toggle>Manage ▾</button>
                                    <div class="dropdown-menu" data-dropdown-menu hidden>
                                        <a class="dropdown-item" href="{{ route('platform.schools.billing', $inv->school_id) }}"><x-erp-icon name="eye" style="width:15px;height:15px"/> View School Billing</a>
                                        @if(!in_array($inv->status, ['Paid', 'Cancelled'], true))
                                            <form method="post" action="{{ route('platform.schools.invoices.pay', [$inv->school_id, $inv->id]) }}">@csrf
                                                <button type="submit" class="dropdown-item"><x-erp-icon name="check" style="width:15px;height:15px;color:#16a34a"/> Mark Paid</button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="empty">No invoices found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $invoices->links() }}</div>
    </section>
@endif

<div id="platform-invoice-modal" data-modal hidden style="position:fixed;inset:0;background:rgba(15,23,42,.5);display:grid;place-items:center;z-index:50;padding:16px">
    <section class="card" style="width:min(100%,480px)">
        <header class="card-header"><div><h2>New Platform Invoice</h2></div><button type="button" class="icon-button" data-modal-close>✕</button></header>
        <form method="post" action="{{ route('platform.billing.invoice.create') }}" class="card-body">
            @csrf
            <div class="form-grid" style="grid-template-columns:1fr">
                <label>School *
                    <select name="school_id" required>
                        @foreach($schools as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Description *<input type="text" name="description" required placeholder="e.g. Enterprise Plan Renewal"></label>
                <label>Amount (₹) *<input type="number" step="0.01" name="amount" required min="1"></label>
                <label>Due Date *<input type="date" name="due_at" required value="{{ now()->addDays(15)->toDateString() }}"></label>
            </div>
            <div class="heading-actions" style="justify-content:flex-end">
                <button type="button" class="button secondary" data-modal-close>Cancel</button>
                <button type="submit" class="button btn-orange">Create Invoice</button>
            </div>
        </form>
    </section>
</div>
@endsection
