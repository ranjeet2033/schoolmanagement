@extends('erp.layout')
@section('title', 'Fee Collections Report')
@section('content')
<div class="page-heading">
    <div><h1>Fee Collections Report</h1><p>Platform-wide student fee receipts and payment modes.</p></div>
    <div class="heading-actions">
        <a href="{{ route('erp.export', 'fees') }}" class="button" style="background:#16a34a;color:#fff"><x-erp-icon name="download"/> Export to CSV</a>
    </div>
</div>

<section class="card">
    <div class="table-wrap">
        <table>
            <thead class="dark">
                <tr><th>#</th><th>Date</th><th>Receipt Details</th><th>Student Name</th><th>School</th><th>Mode / Method</th><th>Amount</th></tr>
            </thead>
            <tbody>
                @forelse($collections as $idx => $fee)
                    <tr>
                        <td>{{ $idx + 1 }}.</td>
                        <td><strong>{{ \Illuminate\Support\Carbon::parse($fee->day)->format('d M, Y') }}</strong></td>
                        <td><span style="color:#0284c7;font-weight:700">#FEE-{{ date('Y') }}-{{ str_pad((string)$fee->id, 4, '0', STR_PAD_LEFT) }}</span></td>
                        <td><strong>{{ $fee->student_name }}</strong><small style="display:block;color:var(--muted)">Adm: {{ $fee->admission }}</small></td>
                        <td>{{ $fee->school_name }}</td>
                        <td><span class="badge gray">{{ $fee->status === 'Paid' ? 'CASH / UPI' : $fee->status }}</span></td>
                        <td><strong>₹ {{ number_format($fee->amount, 2) }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">No fee collections recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
