@extends('erp.layout')
@section('title', $addon ? 'Edit Plan Add-on' : 'New Plan Add-on')
@section('content')
<div class="page-heading">
    <div><h1>{{ $addon ? 'Edit Plan Add-on' : 'New Plan Add-on' }}</h1></div>
    <div class="heading-actions">
        <a href="{{ route('platform.addons') }}" class="button secondary">← Back to Add-ons</a>
    </div>
</div>

<details class="info-accordion">
    <summary><span><x-erp-icon name="alert" style="color:#0284c7;width:16px;height:16px"/> How add-ons work</span><span>▾</span></summary>
    <div class="info-accordion-body">
        Add-ons let schools purchase extra modules, storage packs, student seat packs, or communication channels independently of their base subscription plan. You can also bundle any add-on free inside a plan from <strong>Plans → Edit Plan</strong>.
    </div>
</details>

@php
    $selectedType = old('category', $addon->category ?? 'Modules');
    $selectedModule = old('grants_module', $addon->grants_module ?? 'front_office');
    $initMonthly = $addon ? ($addon->monthly_price > 0 ? $addon->monthly_price : $addon->price) : '0.00';
    $initYearly = $addon ? ($addon->yearly_price > 0 ? $addon->yearly_price : ($addon->price * 10)) : '0.00';
@endphp

<section class="card">
    <header class="card-header" style="background:#0284c7;color:#fff">
        <div><h2 style="color:#fff">Add-on Details</h2></div>
    </header>
    <form method="post" action="{{ route('platform.addons.save') }}" class="card-body">
        @csrf
        @if($addon)<input type="hidden" name="id" value="{{ $addon->id }}">@endif

        <div class="form-grid" style="grid-template-columns:1fr">
            <label>Add-on Name *
                <input type="text" name="name" required value="{{ old('name', $addon->name ?? '') }}" placeholder="e.g., Transport Module, Extra 5 GB Storage">
            </label>
        </div>

        <div class="form-grid" style="grid-template-columns:1fr 1fr">
            <label>Type *
                <select name="category" id="addon-type-select">
                    @foreach([
                        'Modules' => 'Module — unlocks a feature',
                        'Storage' => 'Storage — extra disk quota',
                        'Seats' => 'Seats — extra student capacity',
                        'Channels' => 'Channels — SMS / WhatsApp credits',
                        'Flat' => 'Flat — custom service',
                    ] as $val => $label)
                        <option value="{{ $val }}" @selected($selectedType === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label id="addon-module-wrap" @if($selectedType !== 'Modules') hidden @endif>Module Key *
                <select name="grants_module">
                    @foreach(config('erp') as $modKey => [$modLabel])
                        <option value="{{ $modKey }}" @selected($selectedModule === $modKey)>{{ $modLabel }} ({{ $modKey }})</option>
                    @endforeach
                </select>
                <small style="color:var(--muted);font-weight:400">Core modules are always on and cannot be sold as add-ons.</small>
            </label>
        </div>

        <div class="form-grid" style="grid-template-columns:1fr 1fr">
            <label>Price / month (₹) *
                <input type="number" step="0.01" min="0" name="monthly_price" required value="{{ old('monthly_price', $initMonthly) }}">
            </label>
            <label>Price / year (₹) *
                <input type="number" step="0.01" min="0" name="yearly_price" required value="{{ old('yearly_price', $initYearly) }}">
            </label>
        </div>

        <div class="form-grid" style="grid-template-columns:1fr">
            <label>Description
                <textarea name="description" rows="2" placeholder="Shown to schools on the add-on picker">{{ old('description', $addon->description ?? '') }}</textarea>
            </label>
        </div>

        <div style="margin:10px 0 18px">
            <input type="hidden" name="is_active" value="0">
            <label style="display:inline-flex;align-items:center;gap:10px;cursor:pointer;font-weight:650">
                <input type="checkbox" class="erp-switch" name="is_active" value="1" @checked(old('is_active', $addon ? (bool) $addon->is_active : true))>
                <span>Active — available for plans to offer</span>
            </label>
        </div>

        <div class="row-actions">
            <button type="submit" class="button btn-orange">{{ $addon ? 'Save Add-on' : 'Create Add-on' }}</button>
            <a href="{{ route('platform.addons') }}" class="button secondary">Cancel</a>
        </div>
    </form>
</section>

<script>
document.getElementById('addon-type-select')?.addEventListener('change', (e) => {
    const wrap = document.getElementById('addon-module-wrap');
    if (wrap) wrap.hidden = e.target.value !== 'Modules';
});
</script>
@endsection
