@extends('erp.layout')
@section('title', 'Global Communications Report')
@section('content')
<div class="page-heading">
    <div><h1>Global Communications Report</h1></div>
</div>

<div class="grid-3">
    <div class="kpi-solid green"><small>Total Sent</small><strong>{{ number_format($totalSent) }}</strong></div>
    <div class="kpi-solid rose"><small>Total Failed</small><strong>{{ number_format($totalFailed) }}</strong></div>
    <div class="kpi-solid" style="background:#0891b2">
        <small>Breakdown by Channel</small>
        <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px">
            @foreach($byChannel as $ch => $cnt)
                <span style="background:#fff;color:#0f172a;padding:2px 7px;border-radius:5px;font-size:11px;font-weight:700">{{ $ch }}: {{ $cnt }}</span>
            @endforeach
        </div>
    </div>
</div>

<section class="card" style="margin-bottom:16px">
    <header class="card-header">
        <div><h2>Filter Communications</h2></div>
        <a href="{{ route('platform.reports.communications', ['export' => 'csv'] + request()->query()) }}" class="button" style="background:#16a34a;color:#fff;min-height:32px;padding:4px 10px;font-size:12px"><x-erp-icon name="download"/> Export CSV</a>
    </header>
    <form method="get" action="{{ route('platform.reports.communications') }}" class="card-body">
        <div class="form-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr))">
            @if($schools->count() > 1)
                <label>School<select name="school_id"><option value="">All Schools</option>@foreach($schools as $s)<option value="{{ $s->id }}" @selected(request('school_id')==$s->id)>{{ $s->name }}</option>@endforeach</select></label>
            @endif
            <label>Channel<select name="channel"><option value="">All Channels</option>@foreach(['MAIL','SMS','FCMCHANNEL','WHATSAPP','TELEGRAMCHANNEL'] as $c)<option @selected(request('channel')===$c)>{{ $c }}</option>@endforeach</select></label>
            <label>Status<select name="status"><option value="">All Statuses</option><option @selected(request('status')==='Sent')>Sent</option><option @selected(request('status')==='Failed')>Failed</option></select></label>
            <label>Search<input type="search" name="q" value="{{ request('q') }}" placeholder="Recipient or subject..."></label>
        </div>
        <div class="heading-actions" style="justify-content:flex-end">
            <button type="submit" class="button btn-orange">Apply Filters</button>
            <a href="{{ route('platform.reports.communications') }}" class="button secondary">Reset</a>
        </div>
    </form>
</section>

<section class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Date</th><th>School</th><th>Channel</th><th>Recipient</th><th>Status</th><th>Subject / Reason</th></tr></thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td>{{ \Illuminate\Support\Carbon::parse($log->created_at)->format('M d, Y h:i A') }}</td>
                        <td><strong>{{ $log->school_name ?? 'Platform' }}</strong></td>
                        <td><span class="badge cyan">{{ $log->channel }}</span></td>
                        <td>{{ $log->recipient }}</td>
                        <td><span class="badge {{ $log->status === 'Sent' ? 'green' : 'rose' }}">{{ $log->status }}</span></td>
                        <td>{{ $log->subject ?: 'N/A' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">No communication logs found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $logs->links() }}</div>
</section>
@endsection
