@extends('erp.layout')
@section('title', 'Income & Expense Report')
@section('content')
<div class="page-heading">
    <div><h1>Income &amp; Expense Report</h1></div>
    <div class="heading-actions">
        <a href="{{ route('erp.export', 'fees') }}" class="button" style="background:#16a34a;color:#fff"><x-erp-icon name="download"/> Export to CSV</a>
    </div>
</div>

<section class="card" style="margin-bottom:16px">
    <header class="card-header"><div><h2>Filter Report</h2></div></header>
    <form method="get" action="{{ route('platform.reports.income-expense') }}" class="card-body">
        <div class="form-grid" style="grid-template-columns:2fr 1fr 1fr">
            <label>Filter by School<select name="school_id"><option value="">All Schools</option>@foreach($schools as $s)<option value="{{ $s->id }}" @selected(request('school_id')==$s->id)>{{ $s->name }}</option>@endforeach</select></label>
            <label>Start Date<input type="date" name="start" value="{{ request('start') }}"></label>
            <label>End Date<input type="date" name="end" value="{{ request('end') }}"></label>
        </div>
        <div class="heading-actions" style="justify-content:flex-end">
            <button type="submit" class="button btn-orange">Run Report</button>
            <a href="{{ route('platform.reports.income-expense') }}" class="button secondary">Reset</a>
        </div>
    </form>
</section>

@foreach($summaryRows as $row)
    <div class="grid-4" style="margin-bottom:10px">
        <div class="kpi-solid" style="background:#0891b2"><small>Total Income · {{ $row->name }}</small><strong>₹{{ number_format($row->income, 2) }}</strong></div>
        <div class="kpi-solid rose"><small>Pending / Due</small><strong>₹{{ number_format($row->pending, 2) }}</strong></div>
        <div class="kpi-solid green"><small>Net Collected</small><strong>₹{{ number_format($row->income - $row->pending, 2) }}</strong></div>
        <div class="kpi-solid" style="background:#64748b"><small>{{ $row->name }}</small><strong>{{ $row->students_count }} Students</strong></div>
    </div>
@endforeach
@endsection
