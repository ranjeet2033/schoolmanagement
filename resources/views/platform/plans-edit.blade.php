@extends('erp.layout')
@section('title', ($plan ? 'Edit' : 'Create').' Subscription Plan')
@section('content')
@php
    $selectedModel = old('billing_model', $plan->billing_model ?? 'Flat');
    $selectedPerms = json_decode($plan->module_permissions ?? '[]', true) ?: [];
    $selectedAddons = json_decode($plan->included_addons ?? '[]', true) ?: [];
    $initMonthly = $plan ? ($plan->monthly_price > 0 ? $plan->monthly_price : $plan->price) : 499;
    $initYearly = $plan ? ($plan->yearly_price > 0 ? $plan->yearly_price : ($plan->billing_cycle === 'Yearly' ? $plan->price : $plan->price * 10)) : 4990;
    $allModules = [
        'School Website', 'Homework', 'Library Management', 'Transport', 'Hostel', 'Inventory',
        'Asset Management', 'AI Assistant & Analytics', 'Knowledge Base & Chatbot', 'Study Center',
        'Live Classes', 'Accounts & Finance', 'Front Office', 'Lead Management', 'Communications',
        'Online Examinations', 'Biometric Attendance', 'CBC / Competency Academics', 'Holistic Progress Card',
        'Student Health Records', 'Apps Center', 'Parent-Teacher Meetings', 'Lesson Planner',
        'Digital Evaluation (OSM)', 'QR Code Attendance', 'Assessment', 'Surveys & Feedback',
        'Student-Teacher Chat', 'Compliance & Governance', 'CCTV / Live Surveillance',
        'Engagement & Creatives', 'Alumni', 'Classroom Management', 'Lab Management',
        'Canteen & Cashless Campus', 'Online Courses',
    ];
@endphp

<div class="page-heading">
    <div><h1>{{ $plan ? 'Edit Subscription Plan' : 'Create Subscription Plan' }}</h1></div>
    <div class="heading-actions">
        <a href="{{ route('platform.plans') }}" class="button secondary">← Back to Plans</a>
    </div>
</div>

<section class="card">
    <header class="card-header" style="background:#0284c7;color:#fff">
        <div><h2 style="color:#fff">Plan Details</h2></div>
    </header>
    <form method="post" action="{{ route('platform.plans.save') }}" class="card-body">
        @csrf
        @if($plan)<input type="hidden" name="id" value="{{ $plan->id }}">@endif

        <div class="form-grid" style="grid-template-columns:1fr">
            <label>Plan Name *<input type="text" name="name" required value="{{ old('name', $plan->name ?? '') }}" placeholder="e.g. Base with Limit"></label>
        </div>

        <strong style="display:block;font-size:12px;margin-bottom:8px">Billing Model *</strong>
        <div class="model-grid">
            @foreach(['Flat', 'Per student', 'Tiered + seat packs', 'Hybrid'] as $m)
                <label class="model-tab">
                    <input type="radio" name="billing_model" value="{{ $m }}" @checked($selectedModel === $m)>
                    <span>{{ $m }}</span>
                </label>
            @endforeach
        </div>

        <div class="table-wrap" style="border:1px solid var(--line);border-radius:8px;margin-bottom:16px">
            <table>
                <thead><tr><th>Model</th><th>What the school pays</th><th>What happens at the seat limit</th></tr></thead>
                <tbody>
                    <tr><td><strong>Flat</strong></td><td>One price, whatever the roll.</td><td style="color:#dc2626">Admission is blocked unless Allow overage is enabled.</td></tr>
                    <tr><td><strong>Per student</strong></td><td>Unit rate × active students, recalculated every cycle.</td><td style="color:#16a34a">Never blocked — the bill simply grows.</td></tr>
                    <tr><td><strong>Tiered</strong></td><td>Base price for a bucket of seats; schools buy seat packs to grow.</td><td style="color:#dc2626">Admission is blocked at bucket limit until a seat pack is added.</td></tr>
                    <tr><td><strong>Hybrid</strong></td><td>Base price covers N students, then a unit rate for each one above.</td><td style="color:#16a34a">Never blocked — extra students appear on the next invoice.</td></tr>
                </tbody>
            </table>
        </div>

        <div class="form-grid" style="grid-template-columns:repeat(3,1fr)">
            <label>Max Students *<input type="number" name="student_limit" required min="1" value="{{ old('student_limit', $plan->student_limit ?? 150) }}"></label>
            <label>Storage Limit (MB) *<input type="number" name="storage_limit_mb" required min="100" value="{{ old('storage_limit_mb', $plan->storage_limit_mb ?? 1024) }}"><small style="color:var(--muted)">1024 MB = 1 GB</small></label>
            <label>Trial Duration (Days)<input type="number" name="trial_days" min="0" value="{{ old('trial_days', $plan->trial_days ?? 14) }}"></label>
        </div>

        <div class="form-grid" style="grid-template-columns:1fr 1fr">
            <label>Monthly Price (₹) *<input type="number" step="0.01" name="monthly_price" required min="0" value="{{ old('monthly_price', $initMonthly) }}"></label>
            <label>Yearly Price (₹) *<input type="number" step="0.01" name="yearly_price" required min="0" value="{{ old('yearly_price', $initYearly) }}"></label>
        </div>

        <strong style="display:block;font-size:13px;margin:12px 0 8px">Add-ons Offered <small style="color:var(--muted);font-weight:400">(optional)</small></strong>
        <div class="grid-2" style="gap:10px">
            @foreach($addons as $addon)
                <label style="border:1px solid var(--line);border-radius:8px;padding:10px 12px;display:flex;justify-content:space-between;align-items:center;gap:10px">
                    <span>
                        <strong style="display:block;font-size:13px">{{ $addon->name }} <span class="badge cyan" style="margin-left:4px">{{ $addon->category }}</span></strong>
                        <small style="color:var(--muted)">₹{{ number_format($addon->monthly_price ?: $addon->price) }}/mo · Included free with this plan</small>
                    </span>
                    <input type="checkbox" name="included_addons[]" value="{{ $addon->id }}" @checked(in_array($addon->id, $selectedAddons)) style="width:17px;height:17px">
                </label>
            @endforeach
        </div>

        <div style="display:grid;gap:10px;margin:14px 0">
            <input type="hidden" name="is_public" value="0">
            <label style="display:flex;align-items:center;gap:8px;font-weight:600">
                <input type="checkbox" name="is_public" value="1" @checked(old('is_public', $plan->is_public ?? true)) style="width:16px;height:16px">
                <span>Public — list on the pricing page and the sign-up form</span>
            </label>
            <label style="display:flex;align-items:center;gap:8px;font-weight:600">
                <input type="checkbox" name="allow_overage" value="1" @checked(old('allow_overage', $plan->allow_overage ?? false)) style="width:16px;height:16px">
                <span>Allow overage — admit past the limit and bill extras on the next renewal</span>
            </label>
        </div>

        <div class="form-grid" style="grid-template-columns:1fr">
            <label>Description<textarea name="description" rows="2">{{ old('description', $plan->description ?? '') }}</textarea></label>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;margin:12px 0 8px">
            <strong style="font-size:13px">Module Permissions (Optional)</strong>
            <div class="row-actions">
                <button type="button" class="button secondary" style="min-height:28px;padding:3px 10px;font-size:11.5px" onclick="document.querySelectorAll('#plan-modules-grid input[type=checkbox]').forEach(c => c.checked = true)">Select All</button>
                <button type="button" class="button secondary" style="min-height:28px;padding:3px 10px;font-size:11.5px" onclick="document.querySelectorAll('#plan-modules-grid input[type=checkbox]').forEach(c => c.checked = false)">Clear All</button>
            </div>
        </div>
        <div class="grid-3" style="gap:8px" id="plan-modules-grid">
            @foreach($allModules as $mod)
                <label style="display:flex;align-items:center;gap:8px;font-size:12px;font-weight:600">
                    <input type="checkbox" name="module_permissions[]" value="{{ $mod }}" @checked(in_array($mod, $selectedPerms)) style="width:15px;height:15px">
                    <span>{{ $mod }}</span>
                </label>
            @endforeach
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-top:18px;padding-top:14px;border-top:1px solid var(--line)">
            <div class="row-actions">
                <label style="display:flex;align-items:center;gap:6px;font-weight:650;color:#0284c7">
                    <input type="checkbox" name="is_trial" value="1" @checked(old('is_trial', $plan->is_trial ?? false))> Mark as "Trial Plan"?
                </label>
                <label style="display:flex;align-items:center;gap:6px;font-weight:650;color:#16a34a">
                    <input type="checkbox" name="is_popular" value="1" @checked(old('is_popular', $plan->is_popular ?? false))> Mark as "Most Popular"?
                </label>
            </div>
            <button type="submit" class="button btn-cyan"><x-erp-icon name="check"/> Save Plan</button>
        </div>
    </form>
</section>
@endsection
