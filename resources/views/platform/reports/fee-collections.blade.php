@extends('erp.layout')
@section('title', 'Fee Collections Report')
@section('content')
<div class="page-heading">
    <div>
        <div class="eyebrow">Reports</div>
        <h1>Fee Collections Report</h1>
        <p>Scoped student fee receipts, net amounts, and payment modes.</p>
    </div>
    <div class="heading-actions">
        <a href="{{ route('erp.export', 'fees') }}" class="button" style="background:#16a34a;color:#fff"><x-erp-icon name="download"/> Export to CSV</a>
    </div>
</div>

<div class="grid-3" style="margin-bottom:16px">
    <div class="kpi-solid green"><small>Total Collected (Net)</small><strong>₹{{ number_format($totalCollected ?? 0, 2) }}</strong></div>
    <div class="kpi-solid rose"><small>Total Pending (Net)</small><strong>₹{{ number_format($totalPending ?? 0, 2) }}</strong></div>
    <div class="kpi-solid" style="background:#0891b2"><small>Matching Records</small><strong>{{ number_format($collections->total()) }}</strong></div>
</div>

<section class="card" style="margin-bottom:16px">
    <form method="get" action="{{ route('platform.reports.fee-collections') }}" class="card-body">
        <div class="form-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr))">
            @if(isset($schools) && $schools->count() > 1)
                <label>School<select name="school_id"><option value="">All Schools</option>@foreach($schools as $s)<option value="{{ $s->id }}" @selected(request('school_id')==$s->id)>{{ $s->name }}</option>@endforeach</select></label>
            @endif
            <label>Status<select name="status"><option value="">All Statuses</option><option value="Paid" @selected(request('status')==='Paid')>Paid</option><option value="Pending" @selected(request('status')==='Pending')>Pending</option></select></label>
            <label>Search<input type="search" name="q" value="{{ request('q') }}" placeholder="Student, admission, fee..."></label>
        </div>
        <div class="heading-actions" style="justify-content:flex-end;margin-top:10px">
            <button type="submit" class="button btn-orange">Apply Filters</button>
            <a href="{{ route('platform.reports.fee-collections') }}" class="button secondary">Reset</a>
        </div>
    </form>
</section>

<section class="card">
    <div class="table-wrap">
        <table>
            <thead class="dark">
                <tr><th>#</th><th>Date</th><th>Receipt Details</th><th>Student Name</th><th>School</th><th>Mode / Status</th><th>Amount</th></tr>
            </thead>
            <tbody>
                @forelse($collections as $idx => $fee)
                    @php
                        $effectiveAmt = $fee->status === 'Paid' ? ($fee->paid_amount ?? $fee->net_amount ?? $fee->amount) : ($fee->net_amount ?? $fee->amount);
                    @endphp
                    <tr>
                        <td>{{ $collections->firstItem() + $idx }}.</td>
                        <td><strong>{{ \Illuminate\Support\Carbon::parse($fee->day)->format('d M, Y') }}</strong></td>
                        <td><span style="color:#0284c7;font-weight:700">#FEE-{{ date('Y') }}-{{ str_pad((string)$fee->id, 4, '0', STR_PAD_LEFT) }}</span></td>
                        <td><strong>{{ $fee->student_name }}</strong><small style="display:block;color:var(--muted)">Adm: {{ $fee->admission }}</small></td>
                        <td>{{ $fee->school_name }}</td>
                        <td><span class="badge {{ $fee->status === 'Paid' ? 'green' : 'gray' }}">{{ $fee->status === 'Paid' ? ($fee->payment_method ?? 'CASH / UPI') : $fee->status }}</span></td>
                        <td><strong>₹ {{ number_format((float) $effectiveAmt, 2) }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">No fee collections recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($collections->hasPages())<div class="pagination">{{ $collections->links() }}</div>@endif
</section>
@endsection
