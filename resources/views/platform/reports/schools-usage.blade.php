@extends('erp.layout')
@section('title', 'Schools Usage & Health Report')
@section('content')
<div class="page-heading">
    <div><h1>Schools Usage &amp; Health Report</h1></div>
    <div class="heading-actions">
        @if(auth()->user()->hasPermission('platform.schools'))
            <a href="{{ route('erp.export', 'schools') }}" class="button" style="background:#16a34a;color:#fff"><x-erp-icon name="download"/> Export to CSV</a>
        @endif
    </div>
</div>

<section class="card" style="margin-bottom:16px">
    <header class="card-header"><div><h2>Search &amp; Filters</h2></div></header>
    <form method="get" action="{{ route('platform.reports.schools-usage') }}" class="card-body">
        <div class="form-grid" style="grid-template-columns:repeat(4,1fr)">
            <label>Status<select name="status"><option value="">All Statuses</option>@foreach(['Active','Inactive','Suspended'] as $st)<option @selected(request('status')===$st)>{{ $st }}</option>@endforeach</select></label>
            <label>Plan Tier<select name="plan_id"><option value="">All Plans</option>@foreach($plans as $p)<option value="{{ $p->id }}" @selected(request('plan_id')==$p->id)>{{ $p->name }}</option>@endforeach</select></label>
            <label>Expiry Window<select name="expiry"><option value="">Any Expiry</option><option value="30" @selected(request('expiry')==='30')>Expiring in 30 days</option><option value="expired" @selected(request('expiry')==='expired')>Expired</option></select></label>
            <label>Keywords<input type="search" name="q" value="{{ request('q') }}" placeholder="Name, City, or Email..."></label>
        </div>
        <div class="heading-actions" style="justify-content:flex-end">
            <button type="submit" class="button btn-orange">Apply Filters</button>
            <a href="{{ route('platform.reports.schools-usage') }}" class="button secondary">Reset</a>
        </div>
    </form>
</section>

<section class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Institution</th><th>Students</th><th>Staff</th><th>Classes</th><th>Expiry</th><th>Status</th><th>LTV Revenue</th></tr></thead>
            <tbody>
                @forelse($rows as $idx => $r)
                    @php
                        $daysLeft = $r->subscription_ends_at ? now()->startOfDay()->diffInDays(\Illuminate\Support\Carbon::parse($r->subscription_ends_at), false) : null;
                    @endphp
                    <tr>
                        <td>{{ $idx + 1 }}.</td>
                        <td><strong>{{ $r->name }}</strong><small style="display:block;color:var(--muted)">{{ $r->plan_name ?? 'Trial Plan' }}</small></td>
                        <td><strong>{{ number_format($r->students_count) }}</strong></td>
                        <td>{{ number_format($r->staff_count) }}</td>
                        <td>{{ number_format($r->classes_count) }}</td>
                        <td>
                            @if($r->subscription_ends_at)
                                <strong style="color:{{ $daysLeft < 0 ? '#dc2626' : '#16a34a' }}">{{ \Illuminate\Support\Carbon::parse($r->subscription_ends_at)->format('M d, Y') }}</strong>
                                <small style="display:block;color:{{ $daysLeft < 0 ? '#dc2626' : '#16a34a' }}">{{ $daysLeft < 0 ? 'Expired' : $daysLeft.' days left' }}</small>
                            @else
                                —
                            @endif
                        </td>
                        <td><span class="badge {{ $r->status === 'Active' ? 'green' : ($r->status === 'Suspended' ? 'rose' : 'gray') }}">{{ strtoupper($r->status) }}</span></td>
                        <td><strong>{{ number_format($r->ltv_revenue, 2) }}</strong><small style="display:block;color:var(--muted)">INR</small></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">No schools found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
