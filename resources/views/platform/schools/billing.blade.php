@extends('erp.layout')
@section('title', 'Billing · '.$school->name)
@section('content')
<div class="page-heading">
    <div>
        <h1>Billing</h1>
        <p>{{ $school->name }} — invoices, payments and the details printed in the <strong>Billed To</strong> block.</p>
    </div>
    <div class="heading-actions">
        <button type="button" class="button" style="background:#ea580c;color:#fff" data-modal-open="new-invoice-modal"><x-erp-icon name="plus"/> New Invoice</button>
        <a class="button secondary" href="{{ route('platform.schools') }}">← Back to Schools</a>
    </div>
</div>

<section class="card" style="margin-bottom:16px">
    <header class="card-header"><div><h2>Invoices</h2></div></header>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Invoice #</th>
                    <th>Description</th>
                    <th>Issued</th>
                    <th>Due Date</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $inv)
                    <tr>
                        <td><strong>{{ $inv->invoice_number }}</strong></td>
                        <td>{{ $inv->description }}</td>
                        <td>{{ $inv->issued_at }}</td>
                        <td>{{ $inv->due_at }}</td>
                        <td><strong>₹{{ number_format($inv->total_amount, 2) }}</strong></td>
                        <td><span class="status {{ strtolower($inv->status) }}">{{ $inv->status }}</span></td>
                        <td>
                            @if($inv->status !== 'Paid')
                                <form method="post" action="{{ route('platform.schools.invoices.pay', [$school->id, $inv->id]) }}">@csrf
                                    <button type="submit" class="button primary" style="min-height:30px;padding:4px 10px;font-size:12px">Mark Paid</button>
                                </form>
                            @else
                                <small style="color:var(--muted)">Paid {{ $inv->paid_at ? \Illuminate\Support\Carbon::parse($inv->paid_at)->format('d M Y') : '' }}</small>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">No invoices yet. Use <strong>New Invoice</strong> to bill this school.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<div class="grid-sidebar">
    <section class="card">
        <header class="card-header"><div><h2>Billing Details</h2></div></header>
        <form method="post" action="{{ route('platform.schools.billing.save', $school->id) }}" class="card-body">
            @csrf
            <div class="form-grid" style="grid-template-columns:1fr 1fr">
                <label style="grid-column:1/-1">Legal Name on Invoice *
                    <input type="text" name="legal_name" value="{{ old('legal_name', $billing['legal_name'] ?? $school->name) }}" required>
                </label>
                <label style="grid-column:1/-1">Billing Address
                    <textarea name="address" rows="2">{{ old('address', $billing['address'] ?? $school->city) }}</textarea>
                </label>
                <label>City<input type="text" name="city" value="{{ old('city', $billing['city'] ?? '') }}"></label>
                <label>PIN / Postal Code<input type="text" name="postal_code" value="{{ old('postal_code', $billing['postal_code'] ?? '') }}"></label>
                <label>Country Code *<input type="text" name="country_code" value="{{ old('country_code', $billing['country_code'] ?? 'IN') }}" required></label>
                <label>State / Region<input type="text" name="state" value="{{ old('state', $billing['state'] ?? '') }}" placeholder="e.g. Chhattisgarh"></label>
                <label>Tax Number Type
                    <select name="tax_type">
                        @foreach(['GSTIN', 'VAT', 'TIN', 'None'] as $tt)
                            <option value="{{ $tt }}" @selected(($billing['tax_type'] ?? 'GSTIN') === $tt)>{{ $tt }}</option>
                        @endforeach
                    </select>
                </label>
                <label>GSTIN / VAT Number (optional)<input type="text" name="tax_number" value="{{ old('tax_number', $billing['tax_number'] ?? '') }}" placeholder="E.G. 27AAPFU0939F1ZV"></label>
                <label>Send Invoices To<input type="email" name="send_to" value="{{ old('send_to', $billing['send_to'] ?? $school->email) }}"></label>
                <label>CC (comma-separated)<input type="text" name="cc" value="{{ old('cc', $billing['cc'] ?? '') }}" placeholder="principal@school.edu"></label>
                <label>PO / Reference Number<input type="text" name="po_number" value="{{ old('po_number', $billing['po_number'] ?? '') }}"></label>
                <label>Payment Terms (days)<input type="number" name="payment_terms" value="{{ old('payment_terms', $billing['payment_terms'] ?? 15) }}"></label>
                <label style="grid-column:1/-1">Invoice Preset
                    <select name="invoice_preset">
                        @foreach(['Platform default (No Tax)', 'GST 18% Inclusive', 'GST 18% Exclusive', 'Export / Zero-rated'] as $preset)
                            <option value="{{ $preset }}" @selected(($billing['invoice_preset'] ?? '') === $preset)>{{ $preset }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <div style="text-align:right">
                <button type="submit" class="button" style="background:#ea580c;color:#fff"><x-erp-icon name="check"/> Save Billing Details</button>
            </div>
        </form>
    </section>

    <section class="card" style="align-self:start">
        <header class="card-header"><div><h2>On the Invoice</h2></div></header>
        <div class="card-body">
            <small style="color:var(--muted);text-transform:uppercase;font-weight:700">Billed To</small>
            <h3 style="margin:6px 0 4px">{{ $billing['legal_name'] ?? $school->name }}</h3>
            <p style="font-size:13px;color:var(--muted)">{{ $billing['address'] ?? $school->city }}</p>
            <p style="font-size:12px;color:var(--muted);margin-top:4px">{{ !empty($billing['tax_number']) ? ($billing['tax_type'] ?? 'GSTIN').': '.$billing['tax_number'] : 'Unregistered (no GSTIN/VAT)' }}</p>
            <p style="font-size:12px;color:var(--muted)">{{ $billing['send_to'] ?? $school->email }}</p>
            <hr style="border:0;border-top:1px solid var(--line);margin:14px 0">
            <small style="color:var(--muted);text-transform:uppercase;font-weight:700">Tax Treatment</small>
            <p style="font-weight:700;margin-top:4px">{{ $billing['invoice_preset'] ?? 'No Tax' }}</p>
            <small style="color:var(--muted)">Changes are recorded in the platform audit trail.</small>
        </div>
    </section>
</div>

<div id="new-invoice-modal" data-modal hidden style="position:fixed;inset:0;background:rgba(15,23,42,.5);display:grid;place-items:center;z-index:50;padding:16px">
    <section class="card" style="width:min(100%,480px)">
        <header class="card-header">
            <div><h2>Create Invoice</h2><p>Bill {{ $school->name }}</p></div>
            <button type="button" class="icon-button" data-modal-close aria-label="Close">✕</button>
        </header>
        <form method="post" action="{{ route('platform.schools.invoices.create', $school->id) }}" class="card-body">
            @csrf
            <div class="form-grid" style="grid-template-columns:1fr">
                <label>Plan (optional)
                    <select name="plan_id">
                        <option value="">Custom / Add-on</option>
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}">{{ $plan->name }} — ₹{{ number_format($plan->price) }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Description *<input type="text" name="description" required placeholder="e.g. Annual Subscription Renewal"></label>
                <label>Amount (₹) *<input type="number" step="0.01" name="amount" required min="1"></label>
                <label>Tax Amount (₹)<input type="number" step="0.01" name="tax_amount" value="0" min="0"></label>
                <label>Due Date *<input type="date" name="due_at" required value="{{ now()->addDays(15)->toDateString() }}"></label>
            </div>
            <div class="heading-actions" style="justify-content:flex-end">
                <button type="button" class="button secondary" data-modal-close>Cancel</button>
                <button type="submit" class="button primary">Create Invoice</button>
            </div>
        </form>
    </section>
</div>
@endsection
