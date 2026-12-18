@extends('erp.layout')
@section('title', 'Salary Slip')
@section('content')
<div class="page-heading no-print">
    <div><h1>Staff Salary Slip</h1><p>{{ $school->name ?? 'School' }} · Pay Period: {{ $payroll->name }}</p></div>
    <div class="heading-actions">
        <button type="button" class="button btn-cyan" onclick="window.print()">Print Salary Slip</button>
        <a href="{{ route('erp.index', 'payrolls') }}" class="button secondary">← Back to Payroll</a>
    </div>
</div>

<section class="card card-body" style="max-width:720px">
    <div style="display:flex;justify-content:space-between;border-bottom:2px solid var(--line);padding-bottom:12px;margin-bottom:14px">
        <div><h2 style="font-size:20px">{{ $school->name ?? 'School' }}</h2><small style="color:var(--muted)">Pay Slip for {{ $payroll->name }}</small></div>
        <span class="status {{ strtolower($payroll->status) }}">{{ $payroll->status }}</span>
    </div>
    <div class="grid-2" style="margin-bottom:14px">
        <div><small style="color:var(--muted)">Employee</small><strong style="display:block">{{ $staff->name ?? 'Staff' }}</strong></div>
        <div><small style="color:var(--muted)">Designation</small><strong style="display:block">{{ $staff->position ?? 'Staff' }}</strong></div>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Component</th><th>Amount (₹)</th></tr></thead>
            <tbody>
                <tr><td>Basic Salary</td><td>₹{{ number_format($payroll->basic_salary, 2) }}</td></tr>
                <tr><td>Allowances</td><td style="color:#16a34a">+ ₹{{ number_format($payroll->allowances, 2) }}</td></tr>
                <tr><td>Deductions</td><td style="color:#dc2626">- ₹{{ number_format($payroll->deductions, 2) }}</td></tr>
                <tr><th>Net Payable Salary</th><th>₹{{ number_format($payroll->net_salary, 2) }}</th></tr>
            </tbody>
        </table>
    </div>
</section>
@endsection
