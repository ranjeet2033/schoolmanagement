@extends('erp.layout')
@section('title', 'Plan Add-ons')
@section('content')
<details class="info-accordion">
    <summary><span><x-erp-icon name="alert" style="color:#0284c7;width:16px;height:16px"/> How add-ons work</span><span>▾</span></summary>
    <div class="info-accordion-body">
        Add-ons let schools purchase extra modules (Online Exams, Transport, Accounts), storage packs, seat packs, or communication channels independently of their base subscription plan. You can also bundle any add-on free with a plan from <strong>Plans → Edit Plan</strong>.
    </div>
</details>

<div class="page-heading">
    <div><h1>Plan Add-ons <small style="font-size:14px;color:var(--muted);font-weight:500">{{ $counts['all'] }} total</small></h1></div>
    <div class="heading-actions">
        <a href="{{ route('platform.addons.create') }}" class="button btn-orange"><x-erp-icon name="plus"/> New Add-on</a>
    </div>
</div>

<section class="card">
    <div class="tabs-bar">
        @foreach(['all' => 'All', 'Modules' => 'Modules', 'Storage' => 'Storage', 'Seats' => 'Seats', 'Channels' => 'Channels', 'Flat' => 'Flat'] as $k => $lbl)
            <a class="tab-link {{ $tab === $k ? 'active' : '' }}" href="{{ route('platform.addons', array_filter(['tab' => $k, 'q' => request('q')])) }}">
                {{ $lbl }} <span class="tab-count">{{ $counts[$k] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    <form method="get" action="{{ route('platform.addons') }}" class="record-filters" style="justify-content:space-between">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <label class="hub-search" style="max-width:none;flex:1;min-width:220px">
            <x-erp-icon name="search"/><input type="search" name="q" value="{{ request('q') }}" placeholder="Search add-ons...">
        </label>
        <div class="row-actions">
            <select name="sort"><option value="latest">Sort: Latest</option><option value="price" @selected(request('sort') === 'price')>Price</option></select>
            <button type="submit" class="button btn-cyan">Search</button>
        </div>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Add-on</th>
                    <th>Type</th>
                    <th>Grants</th>
                    <th>Monthly</th>
                    <th>Yearly</th>
                    <th>Offered by</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($addons as $addon)
                    <tr>
                        <td>
                            <strong>{{ $addon->name }}</strong>
                            <small style="display:block;color:var(--muted)">{{ $addon->description }}</small>
                        </td>
                        <td><span class="badge cyan">{{ $addon->category }}</span></td>
                        <td><code>{{ $addon->grants_module ?: '—' }}</code></td>
                        <td class="price-green">₹{{ number_format($addon->monthly_price ?: $addon->price, 2) }}</td>
                        <td class="price-green">₹{{ number_format($addon->yearly_price ?: ($addon->price * 10), 2) }}</td>
                        <td>
                            @php $offeredCount = $offeredCounts[$addon->id] ?? 0; @endphp
                            <span class="badge {{ $offeredCount > 0 ? 'gray' : 'amber' }}">{{ $offeredCount > 0 ? $offeredCount.' plan' : 'No plan' }}</span>
                        </td>
                        <td><span class="badge green">{{ $addon->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td>
                            <div class="dropdown" data-dropdown>
                                <button type="button" class="button btn-cyan" style="padding:6px 12px;min-height:32px;font-size:12px" data-dropdown-toggle>Manage ▾</button>
                                <div class="dropdown-menu" data-dropdown-menu hidden>
                                    <a class="dropdown-item" href="{{ route('platform.addons.edit', $addon->id) }}"><x-erp-icon name="edit" style="width:15px;height:15px;color:#0284c7"/> Edit Add-on</a>
                                    <form method="post" action="{{ route('platform.addons.delete', $addon->id) }}" onsubmit="return confirm('Delete add-on?')">@csrf @method('DELETE')
                                        <button type="submit" class="dropdown-item danger"><x-erp-icon name="trash" style="width:15px;height:15px"/> Delete Add-on</button>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">No add-ons found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<div id="new-addon-modal" data-modal hidden style="position:fixed;inset:0;background:rgba(15,23,42,.5);display:grid;place-items:center;z-index:50;padding:16px">
    <section class="card" style="width:min(100%,480px)">
        <header class="card-header"><div><h2>Create Plan Add-on</h2></div><button type="button" class="icon-button" data-modal-close>✕</button></header>
        <form method="post" action="{{ route('platform.addons.save') }}" class="card-body">
            @csrf
            <div class="form-grid" style="grid-template-columns:1fr 1fr">
                <label style="grid-column:1/-1">Add-on Name *<input type="text" name="name" required></label>
                <label>Type *<select name="category"><option>Modules</option><option>Storage</option><option>Seats</option><option>Channels</option><option>Flat</option></select></label>
                <label>Grants Module Key<input type="text" name="grants_module" placeholder="e.g. online_exam"></label>
                <label>Monthly Price (₹) *<input type="number" step="0.01" name="price" required value="299"></label>
                <label>Billing Cycle<select name="billing_cycle"><option>Monthly</option><option>Yearly</option><option>One-time</option></select></label>
                <label style="grid-column:1/-1">Description<textarea name="description" rows="2"></textarea></label>
            </div>
            <div class="heading-actions" style="justify-content:flex-end">
                <button type="button" class="button secondary" data-modal-close>Cancel</button>
                <button type="submit" class="button btn-orange">Create Add-on</button>
            </div>
        </form>
    </section>
</div>
@endsection
