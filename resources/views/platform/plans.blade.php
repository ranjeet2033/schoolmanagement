@extends('erp.layout')
@section('title', 'Subscription Plans')
@section('content')
<div class="page-heading">
    <div>
        <h1>Subscription Plans <small style="font-size:14px;color:var(--muted);font-weight:500">{{ $counts['all'] }} total</small></h1>
    </div>
    <div class="heading-actions">
        <a href="{{ route('platform.plans.create') }}" class="button btn-orange"><x-erp-icon name="plus"/> Add New Plan</a>
    </div>
</div>

<section class="card">
    <div class="tabs-bar">
        @foreach(['all' => 'All', 'paid' => 'Paid', 'trial' => 'Trial', 'popular' => 'Popular', 'unused' => 'Unused'] as $k => $lbl)
            <a class="tab-link {{ $tab === $k ? 'active' : '' }}" href="{{ route('platform.plans', array_filter(['tab' => $k, 'q' => request('q')])) }}">
                {{ $lbl }} <span class="tab-count">{{ $counts[$k] }}</span>
            </a>
        @endforeach
    </div>

    <form method="get" action="{{ route('platform.plans') }}" class="record-filters" style="justify-content:space-between">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <label class="hub-search" style="max-width:none;flex:1;min-width:220px">
            <x-erp-icon name="search"/><input type="search" name="q" value="{{ request('q') }}" placeholder="Search plans...">
        </label>
        <div class="row-actions">
            <select name="sort">
                <option value="latest" @selected(request('sort') === 'latest')>Sort: Latest</option>
                <option value="price_asc" @selected(request('sort') === 'price_asc')>Price: Low to High</option>
                <option value="price_desc" @selected(request('sort') === 'price_desc')>Price: High to Low</option>
            </select>
            <button type="submit" class="button btn-cyan">Search</button>
        </div>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Plan Name</th>
                    <th>Type</th>
                    <th>Visibility</th>
                    <th>Schools</th>
                    <th>Capacity</th>
                    <th>Storage</th>
                    <th>Monthly Price</th>
                    <th>Yearly Price</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($plans as $plan)
                    @php
                        $monthly = $plan->monthly_price > 0 ? $plan->monthly_price : $plan->price;
                        $yearly = $plan->yearly_price > 0 ? $plan->yearly_price : ($plan->billing_cycle === 'Yearly' ? $plan->price : $plan->price * 10);
                        $storageGb = round($plan->storage_limit_mb / 1024, 1);
                    @endphp
                    <tr>
                        <td><strong>#{{ $plan->id }}</strong></td>
                        <td>
                            <strong>{{ $plan->name }}</strong>
                            @if($plan->is_popular)<span class="badge amber" style="margin-left:6px">Popular</span>@endif
                        </td>
                        <td>
                            @if($plan->is_trial)
                                <span class="badge cyan">Trial · {{ $plan->trial_days ?: 30 }} days</span>
                            @else
                                <span class="badge green">Paid</span>
                            @endif
                        </td>
                        <td>
                            @if($plan->is_public ?? true)
                                <span class="badge green">Public</span>
                            @else
                                <span class="badge gray">Hidden</span>
                            @endif
                        </td>
                        <td>
                            <button type="button" class="pill-dark" style="border:0;cursor:pointer" data-modal-open="plan-schools-{{ $plan->id }}" title="View schools on {{ $plan->name }}">
                                <x-erp-icon name="school" style="width:12px;height:12px"/> {{ $schoolCounts[$plan->id] ?? 0 }}
                            </button>
                        </td>
                        <td>
                            @if(($plan->billing_model ?? 'Flat') === 'Per student')
                                <span class="pill-cyan">Billed per student</span>
                            @else
                                <span class="pill-cyan">Up to {{ number_format($plan->student_limit) }} students</span>
                            @endif
                        </td>
                        <td>{{ $storageGb }} GB</td>
                        <td class="price-green">₹{{ number_format($monthly, 2) }}</td>
                        <td class="price-green">₹{{ number_format($yearly, 2) }}</td>
                        <td>
                            <div class="dropdown" data-dropdown>
                                <button type="button" class="button btn-cyan" style="padding:6px 12px;min-height:32px;font-size:12px" data-dropdown-toggle>Manage ▾</button>
                                <div class="dropdown-menu" data-dropdown-menu hidden style="min-width:200px">
                                    <a class="dropdown-item" href="{{ route('platform.plans.edit', $plan->id) }}"><x-erp-icon name="edit" style="width:15px;height:15px;color:#0284c7"/> Edit Plan</a>
                                    <a class="dropdown-item" href="{{ route('platform.schools', ['plan' => $plan->id]) }}"><x-erp-icon name="school" style="width:15px;height:15px;color:#1d4ed8"/> View Schools ({{ $schoolCounts[$plan->id] ?? 0 }})</a>
                                    <div class="dropdown-sep"></div>
                                    <a class="dropdown-item danger" href="{{ route('platform.plans.delete-confirm', $plan->id) }}"><x-erp-icon name="trash" style="width:15px;height:15px"/> {{ ($schoolCounts[$plan->id] ?? 0) > 0 ? 'Move Schools & Delete' : 'Delete Plan' }}</a>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="empty">No subscription plans found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

@foreach($plans as $plan)
    @php $planSchools = $schoolsByPlan->get($plan->id, collect()); @endphp
    <div id="plan-schools-{{ $plan->id }}" data-modal hidden style="position:fixed;inset:0;background:rgba(15,23,42,.5);display:grid;place-items:center;z-index:50;padding:16px">
        <section class="card" style="width:min(100%,680px);max-height:85vh;display:flex;flex-direction:column">
            <header class="card-header">
                <div>
                    <h2>Schools on "{{ $plan->name }}"</h2>
                    <p>{{ $planSchools->count() }} {{ Str::plural('school', $planSchools->count()) }} currently subscribed</p>
                </div>
                <button type="button" class="icon-button" data-modal-close aria-label="Close">✕</button>
            </header>
            <div class="table-wrap" style="overflow:auto;flex:1">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>School Name</th>
                            <th>Status</th>
                            <th>Subscription Ends</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($planSchools as $sch)
                            <tr>
                                <td><strong>#{{ $sch->id }}</strong></td>
                                <td>
                                    <strong style="display:block">{{ $sch->name }}</strong>
                                    <small style="color:var(--muted)">{{ $sch->email }}</small>
                                </td>
                                <td><span class="status {{ strtolower($sch->status) }}">{{ $sch->status }}</span></td>
                                <td>{{ $sch->subscription_ends_at ? \Illuminate\Support\Carbon::parse($sch->subscription_ends_at)->format('d M, Y') : '—' }}</td>
                                <td><a class="text-link" href="{{ route('platform.schools.edit', $sch->id) }}">Edit →</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty">No schools are currently on this plan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 17px;border-top:1px solid var(--line);background:#f8fafc">
                <a class="text-link" href="{{ route('platform.schools', ['plan' => $plan->id]) }}">Open in Manage Schools →</a>
                <button type="button" class="button secondary" data-modal-close>Close</button>
            </div>
        </section>
    </div>
@endforeach
@endsection
