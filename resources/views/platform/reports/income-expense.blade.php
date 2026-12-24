@extends('erp.layout')
@section('title', 'Income & Expense Report')
@section('content')
<div class="page-heading">
    <div>
        <div class="eyebrow">Reports</div>
        <h1>Income &amp; Expense Report</h1>
        <p>Fee collections, accounts ledger income &amp; expenses, pending dues, and net balance.</p>
    </div>
    <div class="heading-actions">
        <a href="{{ route('platform.reports.income-expense', ['export' => 'csv'] + request()->query()) }}" class="button" style="background:#16a34a;color:#fff"><x-erp-icon name="download"/> Export to CSV</a>
    </div>
</div>

<section class="card" style="margin-bottom:16px">
    <header class="card-header"><div><h2>Filter Report</h2></div></header>
    <form method="get" action="{{ route('platform.reports.income-expense') }}" class="card-body">
        <div class="form-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr))">
            @if($schools->count() > 1)
                <label>Filter by School<select name="school_id"><option value="">All Schools</option>@foreach($schools as $s)<option value="{{ $s->id }}" @selected(request('school_id')==$s->id)>{{ $s->name }}</option>@endforeach</select></label>
            @endif
            <label>Start Date<input type="date" name="start" value="{{ $start ?? request('start') }}"></label>
            <label>End Date<input type="date" name="end" value="{{ $end ?? request('end') }}"></label>
        </div>
        <div class="heading-actions" style="justify-content:flex-end;margin-top:10px">
            <button type="submit" class="button btn-orange">Run Report</button>
            <a href="{{ route('platform.reports.income-expense') }}" class="button secondary">Reset</a>
        </div>
    </form>
</section>

@php
    $grandIncome = $summaryRows->sum('income');
    $grandExpense = $summaryRows->sum('expense');
    $grandPending = $summaryRows->sum('pending');
    $grandNet = $grandIncome - $grandExpense;
@endphp
<div class="grid-4" style="margin-bottom:16px">
    <div class="kpi-solid" style="background:#0891b2"><small>Total Income (Fees + Ledger)</small><strong>₹{{ number_format($grandIncome, 2) }}</strong></div>
    <div class="kpi-solid rose"><small>Total Expenses</small><strong>₹{{ number_format($grandExpense, 2) }}</strong></div>
    <div class="kpi-solid green"><small>Net Balance</small><strong>₹{{ number_format($grandNet, 2) }}</strong></div>
    <div class="kpi-solid" style="background:#64748b"><small>Pending / Due Fees</small><strong>₹{{ number_format($grandPending, 2) }}</strong></div>
</div>

<section class="card">
    <header class="card-header"><div><h2>School-wise Income &amp; Expense Breakdown</h2></div></header>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>School</th>
                    <th>Fee Collected</th>
                    <th>Ledger Income</th>
                    <th>Total Income</th>
                    <th>Total Expense</th>
                    <th>Net Balance</th>
                    <th>Pending / Due</th>
                    <th>Students</th>
                </tr>
            </thead>
            <tbody>
                @forelse($summaryRows as $idx => $row)
                    <tr>
                        <td>{{ $idx + 1 }}.</td>
                        <td><strong>{{ $row->name }}</strong></td>
                        <td>₹{{ number_format($row->fee_collected, 2) }}</td>
                        <td>₹{{ number_format($row->ledger_income, 2) }}</td>
                        <td><strong>₹{{ number_format($row->income, 2) }}</strong></td>
                        <td style="color:#dc2626">₹{{ number_format($row->expense, 2) }}</td>
                        <td><strong style="color:{{ $row->net_balance >= 0 ? '#059669' : '#dc2626' }}">₹{{ number_format($row->net_balance, 2) }}</strong></td>
                        <td>₹{{ number_format($row->pending, 2) }}</td>
                        <td>{{ number_format($row->students_count) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty">No schools match the selected filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
