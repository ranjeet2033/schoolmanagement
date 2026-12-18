@extends('erp.layout')
@section('title', 'Manage Schools')
@section('content')
@if($reset = session('security_reset'))
<div id="security-reset-alert" role="status" style="background:#16a34a;color:#fff;border-radius:10px;padding:16px 20px;margin-bottom:16px;position:relative;box-shadow:0 8px 20px rgba(22,163,74,.22)">
    <button type="button" onclick="this.parentElement.remove()" aria-label="Dismiss" style="position:absolute;top:12px;right:14px;background:none;border:0;color:#dcfce7;font-size:18px;line-height:1;cursor:pointer">×</button>
    <div style="display:flex;align-items:center;gap:8px;font-size:17px;font-weight:800;margin-bottom:6px">
        <x-erp-icon name="check" style="width:20px;height:20px"/>
        <span>Success!</span>
    </div>
    <p style="margin:0 0 6px;font-size:13.5px;color:#f0fdf4">New password generated for <strong>{{ $reset['school'] }}</strong>.</p>
    <div style="font-size:13.5px;line-height:1.7">
        <div><strong>Admin Email:</strong> {{ $reset['email'] }}</div>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:2px">
            <strong>New Password:</strong>
            <code id="reset-pwd-val" style="background:rgba(0,0,0,.18);color:#fff;padding:2px 8px;border-radius:5px;font-weight:700;letter-spacing:.03em">{{ $reset['password'] }}</code>
            <button type="button" onclick="navigator.clipboard?.writeText(document.getElementById('reset-pwd-val').textContent); this.textContent='Copied!'; setTimeout(() => this.textContent='Copy', 1800);" style="background:#fff;color:#0f172a;border:0;border-radius:6px;padding:3px 10px;font-size:12px;font-weight:700;cursor:pointer">Copy</button>
        </div>
    </div>
</div>
@endif

<div class="page-heading">
    <div>
        <h1>Manage Schools <small style="font-size:14px;color:var(--muted);font-weight:500">{{ number_format($counts['all']) }} total</small></h1>
    </div>
    <div class="heading-actions">
        <a href="{{ route('platform.schools.create') }}" class="button" style="background:#4f46e5;color:#fff"><x-erp-icon name="plus"/> Add New School</a>
    </div>
</div>

<section class="card">
    <div class="tabs-bar">
        @foreach(['all' => 'All', 'active' => 'Active', 'inactive' => 'Inactive', 'suspended' => 'Suspended', 'expiring' => 'Expiring'] as $key => $label)
            <a class="tab-link {{ $statusTab === $key ? 'active' : '' }}" href="{{ route('platform.schools', array_filter(['tab' => $key, 'q' => request('q'), 'plan' => request('plan')])) }}">
                {{ $label }} <span class="tab-count">{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </div>

    <form method="get" action="{{ route('platform.schools') }}" class="record-filters" style="justify-content:space-between">
        <input type="hidden" name="tab" value="{{ $statusTab }}">
        <label class="hub-search" style="max-width:none;flex:1;min-width:220px">
            <x-erp-icon name="search"/>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name, city, or email...">
        </label>
        <div class="row-actions">
            <select name="plan" aria-label="Filter by plan">
                <option value="">All Plans</option>
                @foreach($plans as $plan)
                    <option value="{{ $plan->id }}" @selected(request('plan') == $plan->id)>{{ $plan->name }}</option>
                @endforeach
            </select>
            <select name="sort" aria-label="Sort schools">
                <option value="latest" @selected(request('sort') === 'latest')>Latest</option>
                <option value="name" @selected(request('sort') === 'name')>Name A–Z</option>
                <option value="expiry" @selected(request('sort') === 'expiry')>Expiry Soonest</option>
            </select>
            <button type="submit" class="button primary">Search</button>
        </div>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>School Details</th>
                    <th>Plan</th>
                    <th>Status</th>
                    <th>DB Rows</th>
                    <th>Registered</th>
                    <th>Subscription</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($schools as $school)
                    <tr>
                        <td><strong>#{{ $school->id }}</strong></td>
                        <td>
                            <strong style="display:block">{{ $school->name }}</strong>
                            <small style="color:var(--muted)"><x-erp-icon name="mail" style="width:12px;height:12px"/> {{ $school->email }}</small>
                        </td>
                        <td><span class="badge {{ $school->plan_color ?? 'cyan' }}">{{ $school->plan_name ?? 'Trial Plan' }}</span></td>
                        <td><span class="status {{ strtolower($school->status) }}">{{ $school->status }}</span></td>
                        <td><strong>{{ number_format($rowCounts[$school->id] ?? 0) }}</strong></td>
                        <td>{{ $school->created_at ? \Illuminate\Support\Carbon::parse($school->created_at)->format('d M, Y') : '—' }}</td>
                        <td>{{ $school->subscription_ends_at ? \Illuminate\Support\Carbon::parse($school->subscription_ends_at)->format('d M, Y') : '—' }}</td>
                        <td>
                            <div class="dropdown" data-dropdown>
                                <button type="button" class="button" style="background:#0891b2;color:#fff;padding:6px 12px;min-height:32px;font-size:12px" data-dropdown-toggle>
                                    Manage ▾
                                </button>
                                <div class="dropdown-menu" data-dropdown-menu hidden>
                                    <a class="dropdown-item" href="{{ route('platform.schools.analytics', $school->id) }}"><x-erp-icon name="chart" style="width:15px;height:15px;color:#0ea5e9"/> Analytics</a>
                                    <a class="dropdown-item" href="{{ route('platform.schools.backups', $school->id) }}"><x-erp-icon name="database" style="width:15px;height:15px;color:#64748b"/> Backups</a>
                                    <a class="dropdown-item" href="{{ route('platform.schools.explorer', $school->id) }}"><x-erp-icon name="grid" style="width:15px;height:15px;color:#16a34a"/> Data Explorer</a>
                                    <a class="dropdown-item" href="{{ route('platform.schools.billing', $school->id) }}"><x-erp-icon name="file" style="width:15px;height:15px;color:#d97706"/> Billing</a>
                                    <div class="dropdown-sep"></div>
                                    <form method="post" action="{{ route('platform.schools.impersonate', $school->id) }}">@csrf
                                        <button type="submit" class="dropdown-item"><x-erp-icon name="arrow" style="width:15px;height:15px"/> Login to Dashboard</button>
                                    </form>
                                    <a class="dropdown-item" href="{{ route('platform.schools.edit', $school->id) }}"><x-erp-icon name="edit" style="width:15px;height:15px;color:#0284c7"/> Edit Settings</a>
                                    <div class="dropdown-sep"></div>
                                    <form method="post" action="{{ route('platform.schools.security-reset', $school->id) }}">@csrf
                                        <button type="submit" class="dropdown-item" style="color:#d97706"><x-erp-icon name="key" style="width:15px;height:15px"/> Security Reset</button>
                                    </form>
                                    <form method="post" action="{{ route('platform.schools.terminate', $school->id) }}" onsubmit="return confirm('Suspend this school account?')">@csrf
                                        <button type="submit" class="dropdown-item danger"><x-erp-icon name="trash" style="width:15px;height:15px"/> Terminate Account</button>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">No schools match your filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $schools->links() }}</div>
</section>

<div id="add-school-modal" data-modal @if(!request()->boolean('new')) hidden @endif style="position:fixed;inset:0;background:rgba(15,23,42,.5);display:grid;place-items:center;z-index:50;padding:16px">
    <section class="card" style="width:min(100%,560px)">
        <header class="card-header">
            <div><h2>Add New School</h2><p>Provision a new tenant school on the platform.</p></div>
            <button type="button" class="icon-button" data-modal-close aria-label="Close">✕</button>
        </header>
        <form method="post" action="{{ route('platform.schools.store') }}" class="card-body">
            @csrf
            <div class="form-grid" style="grid-template-columns:1fr 1fr">
                <label style="grid-column:1/-1">School Name *<input type="text" name="name" required placeholder="e.g. Apex Academy"></label>
                <label>City *<input type="text" name="city" required placeholder="e.g. Delhi"></label>
                <label>Contact Email *<input type="email" name="email" required placeholder="admin@school.edu"></label>
                <label>Plan
                    <select name="plan_id">
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}">{{ $plan->name }} (₹{{ number_format($plan->price) }})</option>
                        @endforeach
                    </select>
                </label>
                <label>Status
                    <select name="status">
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                        <option value="Suspended">Suspended</option>
                    </select>
                </label>
                <label>Subdomain<input type="text" name="subdomain" placeholder="e.g. apex"></label>
                <label>Subscription Expiry<input type="date" name="subscription_ends_at" value="{{ now()->addYear()->toDateString() }}"></label>
            </div>
            <div class="heading-actions" style="justify-content:flex-end">
                <button type="button" class="button secondary" data-modal-close>Cancel</button>
                <button type="submit" class="button primary">Create School</button>
            </div>
        </form>
    </section>
</div>
@endsection
