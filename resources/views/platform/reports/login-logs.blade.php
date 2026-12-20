@extends('erp.layout')
@section('title', 'User Login Report')
@section('content')
<div class="page-heading">
    <div><h1>User Login Report</h1></div>
    <div class="heading-actions">
        @if(auth()->user()->hasPermission('reports.login-logs.clear'))
        <form method="post" action="{{ route('platform.reports.login-logs.clear') }}" onsubmit="return confirm('Clear all login logs?')">@csrf @method('DELETE')
            <button type="submit" class="button" style="background:#e11d48;color:#fff"><x-erp-icon name="trash"/> Clear Logs</button>
        </form>
        @endif
        <a href="{{ route('platform.reports.login-logs', ['export' => 'csv'] + request()->query()) }}" class="button" style="background:#16a34a;color:#fff"><x-erp-icon name="download"/> Export to CSV</a>
    </div>
</div>

<section class="card" style="margin-bottom:16px">
    <header class="card-header"><div><h2>Search &amp; Filters</h2></div></header>
    <form method="get" action="{{ route('platform.reports.login-logs') }}" class="card-body">
        <div class="form-grid" style="grid-template-columns:repeat(3,1fr)">
            <label>Institution
                <select name="school_id">
                    <option value="">All Sites (Platform Wide)</option>
                    @foreach($schools as $s)<option value="{{ $s->id }}" @selected(request('school_id') == $s->id)>{{ $s->name }}</option>@endforeach
                </select>
            </label>
            <label>User Role
                <select name="role">
                    <option value="">All Roles</option>
                    @foreach(['SUPERADMIN', 'SCHOOL ADMIN', 'TEACHER', 'ACCOUNTANT'] as $r)<option @selected(request('role') === $r)>{{ $r }}</option>@endforeach
                </select>
            </label>
            <label>Keyword Search<input type="search" name="q" value="{{ request('q') }}" placeholder="Search by Name, Email, or IP Address..."></label>
            <label>From Date<input type="date" name="from" value="{{ request('from') }}"></label>
            <label>To Date<input type="date" name="to" value="{{ request('to') }}"></label>
            <div style="display:flex;align-items:end;gap:8px">
                <button type="submit" class="button btn-orange">Apply Filters</button>
                <a href="{{ route('platform.reports.login-logs') }}" class="button secondary">Reset</a>
            </div>
        </div>
    </form>
</section>

<section class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Date &amp; Time</th><th>User (Name &amp; Email)</th><th>Role</th><th>School</th><th>IP Address</th><th>Device / Agent</th></tr></thead>
            <tbody>
                @forelse($logs as $idx => $log)
                    <tr>
                        <td>{{ $logs->firstItem() + $idx }}.</td>
                        <td><strong>{{ \Illuminate\Support\Carbon::parse($log->created_at)->format('M d, Y') }}</strong><small style="display:block;color:var(--muted)">{{ \Illuminate\Support\Carbon::parse($log->created_at)->format('h:i A') }}</small></td>
                        <td><strong>{{ $log->user_name }}</strong><small style="display:block;color:var(--muted)">{{ $log->user_email }}</small></td>
                        <td><span class="badge {{ $log->role === 'SUPERADMIN' ? 'rose' : 'blue' }}">{{ $log->role }}</span></td>
                        <td>{{ $log->school_name ?? 'PLATFORM HQ' }}</td>
                        <td><code>{{ $log->ip_address }}</code><small style="display:block;color:#e11d48">{{ $log->location ?? 'Local' }}</small></td>
                        <td>{{ $log->device }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">No login logs match your filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $logs->links() }}</div>
</section>
@endsection
