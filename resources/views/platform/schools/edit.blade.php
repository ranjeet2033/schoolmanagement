@extends('erp.layout')
@section('title', 'Edit School · '.$school->name)
@section('content')
<div class="page-heading">
    <div>
        <h1>Edit School</h1>
        <p>Update tenant identity, domain, subscription &amp; features for <strong>{{ $school->name }}</strong></p>
    </div>
    <div class="heading-actions">
        <a class="button secondary" href="{{ route('platform.schools') }}">← Back to Schools</a>
    </div>
</div>

@php
    $firebase = $branding['firebase'] ?? [];
    $loginDesign = $branding['login_design'] ?? 'default';
    $currentPlan = $plans->firstWhere('id', $school->plan_id);
@endphp

<form method="post" action="{{ route('platform.schools.update', $school->id) }}" enctype="multipart/form-data">
    @csrf @method('PUT')
    <div class="grid-sidebar">
        <div style="display:grid;gap:16px">
            {{-- 1. School Identity --}}
            <section class="card">
                <header class="card-header">
                    <div style="display:flex;align-items:center;gap:10px">
                        <x-erp-icon name="school" style="color:#4f46e5"/>
                        <div><h2>School Identity</h2><p>Core name, URL slug, and contact details.</p></div>
                    </div>
                </header>
                <div class="card-body">
                    <div class="form-grid" style="grid-template-columns:1fr 1fr">
                        <label>School Name *<input type="text" name="name" value="{{ old('name', $school->name) }}" required></label>
                        <label>Subdomain / URL Slug
                            <input type="text" name="subdomain" value="{{ old('subdomain', $school->subdomain) }}" placeholder="e.g. sunrise">
                            <small style="color:var(--muted);font-weight:400">Public portal: <code>/s/{{ $school->subdomain ?: 'school' }}</code></small>
                        </label>
                        <label>Contact Email *<input type="email" name="email" value="{{ old('email', $school->email) }}" required></label>
                        <label>Contact Phone Number<input type="text" name="mobile" value="{{ old('mobile', $billingDetails['mobile'] ?? '') }}" placeholder="+91 98765 43210"></label>
                        <label style="grid-column:1/-1">City / Location<input type="text" name="city" value="{{ old('city', $school->city) }}"></label>
                    </div>
                </div>
            </section>

            {{-- 2. Subscription & Status --}}
            <section class="card">
                <header class="card-header">
                    <div style="display:flex;align-items:center;gap:10px">
                        <x-erp-icon name="calendar" style="color:#0284c7"/>
                        <div><h2>Subscription &amp; Status</h2><p>Manage plan tier, billing status &amp; expiry.</p></div>
                    </div>
                    <span class="status {{ strtolower($school->status) }}">{{ $school->status }}</span>
                </header>
                <div class="card-body">
                    <div class="form-grid" style="grid-template-columns:repeat(3,1fr)">
                        <label>Account Status
                            <select name="status">
                                @foreach(['Active', 'Inactive', 'Suspended'] as $st)
                                    <option value="{{ $st }}" @selected($school->status === $st)>{{ $st }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Subscription Plan
                            <select name="plan_id">
                                @foreach($plans as $plan)
                                    <option value="{{ $plan->id }}" @selected($school->plan_id == $plan->id)>{{ $plan->name }} (₹{{ number_format($plan->price) }})</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Expiration Date
                            <input type="date" name="subscription_ends_at" value="{{ old('subscription_ends_at', $school->subscription_ends_at) }}">
                        </label>
                    </div>
                </div>
            </section>

            {{-- 3. Feature Toggles --}}
            <section class="card">
                <header class="card-header">
                    <div style="display:flex;align-items:center;gap:10px">
                        <x-erp-icon name="settings" style="color:#0ea5e9"/>
                        <div><h2>Feature Toggles</h2><p>Control core capabilities for this tenant.</p></div>
                    </div>
                </header>
                <div class="card-body" style="display:grid;gap:10px">
                    @foreach([
                        ['auto_registration', 'Allow Auto-Registration', 'Enable self-service student & parent registration portal.'],
                        ['alumni_reunion', 'Alumni & Reunion Portal', 'Enable public alumni reunion RSVP pages & tracking.'],
                        ['push_notifications', 'Push Notifications (Real-Time FCM)', 'Deliver instant alerts to mobile & web apps.'],
                        ['sms_notifications', 'SMS Notifications', 'Allow transactional SMS alerts for attendance and fees.'],
                        ['dual_otp', 'Dual Verification System (OTP)', 'Require OTP verification for sensitive account actions.'],
                    ] as [$key, $title, $desc])
                        <label class="toggle-row">
                            <span><strong style="display:block;font-size:13px">{{ $title }}</strong><small style="color:var(--muted);font-size:11.5px">{{ $desc }}</small></span>
                            <input type="checkbox" class="erp-switch" name="toggles[{{ $key }}]" value="1" @checked(!empty($toggles[$key]))>
                        </label>
                    @endforeach
                </div>
            </section>

            {{-- 4. Module Overrides --}}
            <section class="card">
                <header class="card-header">
                    <div style="display:flex;align-items:center;gap:10px">
                        <x-erp-icon name="grid" style="color:#6366f1"/>
                        <div><h2>Module Overrides</h2><p>Select modules explicitly enabled for this school.</p></div>
                    </div>
                    <div class="row-actions">
                        <button type="button" class="button secondary" style="min-height:30px;padding:4px 10px;font-size:11.5px" data-mod-toggle="all">Select All</button>
                        <button type="button" class="button secondary" style="min-height:30px;padding:4px 10px;font-size:11.5px" data-mod-toggle="none">Clear All</button>
                    </div>
                </header>
                <div class="card-body">
                    <div class="grid-3" style="gap:9px;margin:0" id="module-overrides-grid">
                        @foreach(config('erp') as $modKey => [$modLabel])
                            <label style="display:flex;align-items:center;gap:8px;padding:8px 10px;border:1px solid var(--line);border-radius:8px;cursor:pointer;font-size:12.5px">
                                <input type="checkbox" name="overrides[{{ $modKey }}]" value="1" @checked($overrides[$modKey] ?? true) style="width:15px;height:15px">
                                <span>{{ $modLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- 5. Custom Domain, Login Design & Firebase Config --}}
            <section class="card">
                <header class="card-header">
                    <div style="display:flex;align-items:center;gap:10px">
                        <x-erp-icon name="globe" style="color:#7c3aed"/>
                        <div><h2>Custom Domain &amp; White-Labeling</h2><p>Domain mapping, login screen theme &amp; push configuration.</p></div>
                    </div>
                    <span class="badge violet">Enterprise</span>
                </header>
                <div class="card-body" style="display:grid;gap:16px">
                    <div class="form-grid" style="grid-template-columns:1.2fr 0.8fr">
                        <label>Custom Domain (e.g. portal.yourschool.com)
                            <input type="text" name="custom_domain" value="{{ old('custom_domain', $school->custom_domain) }}" placeholder="erp.yourschool.edu">
                        </label>
                        <label>Public Website Template
                            <select name="website_template">
                                @foreach(['classic' => 'Classic School', 'modern' => 'Modern Metro', 'minimal' => 'Minimal Slate'] as $tplKey => $tplName)
                                    <option value="{{ $tplKey }}" @selected(($school->website_template ?? 'classic') === $tplKey)>{{ $tplName }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>

                    <div>
                        <strong style="display:block;font-size:12px;margin-bottom:8px;color:var(--ink)">LOGIN PAGE DESIGN</strong>
                        <div class="login-design-grid">
                            @foreach([
                                ['default', 'System Default (Classic)', 'Clean split layout with school branding', '#f8fafc', '#0284c7'],
                                ['campus-pro', 'Campus Pro (Modern Dark)', 'Bold dark navy card & accent', '#0f172a', '#38bdf8'],
                                ['modern-split', 'Modern Split (Enterprise)', 'Vibrant hero banner + crisp form', '#1d4ed8', '#60a5fa'],
                                ['minimal-mono', 'Minimalist Monochrome', 'High-contrast pure white & slate', '#18181b', '#e4e4e7'],
                                ['aurora-night', 'Aurora Night (Glassmorphic)', 'Dark aurora backdrop with glass card', '#1e1b4b', '#a855f7'],
                                ['minimal-pure', 'Minimalist Pure (Floating)', 'Centered floating card on warm paper', '#fefce8', '#ca8a04'],
                            ] as [$dKey, $dTitle, $dDesc, $bg, $accent])
                                <label class="design-card {{ $loginDesign === $dKey ? 'selected' : '' }}">
                                    <input type="radio" name="login_design" value="{{ $dKey }}" @checked($loginDesign === $dKey)>
                                    <div class="design-thumb" style="background:{{ $bg }}">
                                        <span class="design-thumb-bar" style="background:{{ $accent }}"></span>
                                    </div>
                                    <strong>{{ $dTitle }}</strong>
                                    <small>{{ $dDesc }}</small>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div style="border-top:1px solid var(--line);padding-top:14px">
                        <label class="toggle-row" style="margin-bottom:12px;background:#f8fafc">
                            <span>
                                <strong style="display:block;font-size:13px">Use this school's own Firebase app config</strong>
                                <small style="color:var(--muted);font-size:11.5px">Override platform push keys with this school's Firebase Web SDK credentials.</small>
                            </span>
                            <input type="checkbox" class="erp-switch" name="firebase[enabled]" value="1" id="firebase-toggle" @checked(!empty($firebase['enabled']))>
                        </label>
                        <div id="firebase-fields" class="form-grid" style="grid-template-columns:1fr 1fr" @if(empty($firebase['enabled'])) hidden @endif>
                            <label>API Key (FIREBASE_API_KEY)<input type="text" name="firebase[api_key]" value="{{ $firebase['api_key'] ?? '' }}" placeholder="AIzaSy..."></label>
                            <label>Auth Domain<input type="text" name="firebase[auth_domain]" value="{{ $firebase['auth_domain'] ?? '' }}" placeholder="your-app.firebaseapp.com"></label>
                            <label>Project ID<input type="text" name="firebase[project_id]" value="{{ $firebase['project_id'] ?? '' }}" placeholder="your-project-id"></label>
                            <label>Storage Bucket<input type="text" name="firebase[storage_bucket]" value="{{ $firebase['storage_bucket'] ?? '' }}" placeholder="your-app.appspot.com"></label>
                            <label>Messaging Sender ID<input type="text" name="firebase[messaging_sender_id]" value="{{ $firebase['messaging_sender_id'] ?? '' }}"></label>
                            <label>App ID<input type="text" name="firebase[app_id]" value="{{ $firebase['app_id'] ?? '' }}"></label>
                            <label>Measurement ID<input type="text" name="firebase[measurement_id]" value="{{ $firebase['measurement_id'] ?? '' }}" placeholder="G-XXXXXXXX"></label>
                            <label>VAPID Public Key (Web Push)<input type="text" name="firebase[vapid_key]" value="{{ $firebase['vapid_key'] ?? '' }}"></label>
                        </div>
                    </div>

                    <div style="display:flex;align-items:center;justify-content:space-between;padding-top:10px;border-top:1px solid var(--line)">
                        <small style="color:var(--muted)">Changes apply immediately to this tenant.</small>
                        <button type="submit" class="button" style="background:#4f46e5;color:#fff"><x-erp-icon name="check"/> Update School Settings</button>
                    </div>
                </div>
            </section>

            {{-- 6. Mobile App Branding Override --}}
            <section class="card">
                <header class="card-header">
                    <div style="display:flex;align-items:center;gap:10px">
                        <x-erp-icon name="badge" style="color:#0284c7"/>
                        <div><h2>Mobile App Branding Override</h2><p>Configure primary colors, logo, and mobile app identity.</p></div>
                    </div>
                    <button type="submit" name="reset_branding" value="1" class="button secondary" style="min-height:32px;font-size:12px" onclick="return confirm('Reset branding to platform defaults?')">Reset to Platform Defaults</button>
                </header>
                <div class="card-body" style="display:grid;gap:14px">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
                        <input type="checkbox" class="erp-switch" name="branding[use_defaults]" value="1" @checked(!empty($branding['use_defaults']))>
                        <span style="font-weight:600;font-size:13px">Use platform defaults (always stays in sync with global branding)</span>
                    </label>

                    <div>
                        <small style="color:var(--muted);display:block;font-weight:700;margin-bottom:6px">QUICK COLOR PRESETS</small>
                        <div class="swatch-row">
                            <button type="button" class="swatch" style="background:#0ea5e9" data-swatch data-primary="#0ea5e9" data-secondary="#6366f1" data-accent="#f59e0b" data-danger="#ef4444" title="Azure Blue"></button>
                            <button type="button" class="swatch" style="background:#1e3a8a" data-swatch data-primary="#1e3a8a" data-secondary="#0284c7" data-accent="#f59e0b" data-danger="#dc2626" title="Navy"></button>
                            <button type="button" class="swatch" style="background:#16a34a" data-swatch data-primary="#16a34a" data-secondary="#0d9488" data-accent="#eab308" data-danger="#dc2626" title="Emerald"></button>
                            <button type="button" class="swatch" style="background:#7c3aed" data-swatch data-primary="#7c3aed" data-secondary="#db2777" data-accent="#f59e0b" data-danger="#e11d48" title="Violet"></button>
                            <button type="button" class="swatch" style="background:#ea580c" data-swatch data-primary="#ea580c" data-secondary="#0284c7" data-accent="#ca8a04" data-danger="#b91c1c" title="Coral Orange"></button>
                            <button type="button" class="swatch" style="background:#be123c" data-swatch data-primary="#be123c" data-secondary="#9f1239" data-accent="#f59e0b" data-danger="#991b1b" title="Crimson"></button>
                        </div>
                    </div>

                    <div class="form-grid" style="grid-template-columns:1fr 1fr">
                        <label style="grid-column:1/-1">App Display Name<input type="text" name="branding[app_name]" value="{{ $branding['app_name'] ?? $school->name }}"></label>
                        <label>Primary Color<input type="text" name="branding[primary]" value="{{ $branding['primary'] ?? '#0ea5e9' }}"></label>
                        <label>Secondary Color<input type="text" name="branding[secondary]" value="{{ $branding['secondary'] ?? '#6366f1' }}"></label>
                        <label>Accent Color<input type="text" name="branding[accent]" value="{{ $branding['accent'] ?? '#f59e0b' }}"></label>
                        <label>Danger Color<input type="text" name="branding[danger]" value="{{ $branding['danger'] ?? '#ef4444' }}"></label>
                        <label>School Logo URL<input type="text" name="branding[logo_url]" value="{{ $branding['logo_url'] ?? '' }}" placeholder="https://... or upload below"></label>
                        <label>Upload Logo File<input type="file" name="logo_file" accept=".jpg,.jpeg,.png,.webp,.svg" style="padding:6px"></label>
                    </div>

                    <div style="border-top:1px solid var(--line);padding-top:12px">
                        <label class="toggle-row" style="margin-bottom:10px;background:#f8fafc">
                            <span>
                                <strong style="display:block;font-size:13px">Customize this app for this school</strong>
                                <small style="color:var(--muted);font-size:11.5px">Override Play Store / App Store display name and splash colors.</small>
                            </span>
                            <input type="checkbox" class="erp-switch" name="branding[custom_app_enabled]" value="1" id="custom-app-toggle" @checked(!empty($branding['custom_app_enabled']))>
                        </label>
                        <div id="custom-app-fields" class="form-grid" style="grid-template-columns:repeat(3,1fr)" @if(empty($branding['custom_app_enabled'])) hidden @endif>
                            <label style="grid-column:1/-1">Custom App Name<input type="text" name="branding[custom_app_name]" value="{{ $branding['custom_app_name'] ?? $school->name }}"></label>
                            <label>App Primary<input type="text" name="branding[custom_primary]" value="{{ $branding['custom_primary'] ?? '#0ea5e9' }}"></label>
                            <label>App Secondary<input type="text" name="branding[custom_secondary]" value="{{ $branding['custom_secondary'] ?? '#6366f1' }}"></label>
                            <label>App Accent<input type="text" name="branding[custom_accent]" value="{{ $branding['custom_accent'] ?? '#f59e0b' }}"></label>
                        </div>
                    </div>

                    <div style="text-align:right">
                        <button type="submit" class="button primary"><x-erp-icon name="check"/> Save School Settings &amp; Branding</button>
                    </div>
                </div>
            </section>
        </div>

        <aside style="display:grid;gap:16px;align-content:start">
            <section class="card">
                <header class="card-header">
                    <div><h2>{{ $school->name }}</h2><p>{{ $school->email }}</p></div>
                </header>
                <div class="card-body">
                    <div class="legend-list">
                        <div class="legend-item"><span>Status</span><span class="status {{ strtolower($school->status) }}">{{ $school->status }}</span></div>
                        <div class="legend-item"><span>Plan</span><strong>{{ $currentPlan->name ?? 'Standard' }}</strong></div>
                        <div class="legend-item"><span>Students</span><strong>{{ number_format($studentsCount) }}</strong></div>
                        <div class="legend-item"><span>Registered</span><strong>{{ $school->created_at ? \Illuminate\Support\Carbon::parse($school->created_at)->format('d M, Y') : '—' }}</strong></div>
                        <div class="legend-item"><span>Subscription Ends</span><strong>{{ $school->subscription_ends_at ? \Illuminate\Support\Carbon::parse($school->subscription_ends_at)->format('d M, Y') : '—' }}</strong></div>
                        @if($school->subdomain)
                            <div class="legend-item"><span>Public Site</span><a class="text-link" href="{{ route('public.website', $school->subdomain) }}" target="_blank">/s/{{ $school->subdomain }} ↗</a></div>
                        @endif
                    </div>
                </div>
            </section>

            <section class="card">
                <header class="card-header"><div><h2>About Customizing</h2></div></header>
                <div class="card-body" style="display:grid;gap:10px;font-size:12px;color:#475569;line-height:1.5">
                    <div><strong>Custom Domains:</strong> Point your school's CNAME to the platform host to serve their branded portal.</div>
                    <div><strong>Login Page Design:</strong> Pick a visual login theme that matches the school's brand identity.</div>
                    <div><strong>Firebase Push:</strong> Optional per-school FCM keys for isolated mobile notifications.</div>
                    <div><strong>Mobile Branding:</strong> Override global colors and logos for the school's mobile app.</div>
                </div>
            </section>

            <section class="card">
                <header class="card-header"><div><h2>Bound School Admin</h2></div></header>
                <div class="card-body" style="display:grid;gap:8px;font-size:12.5px">
                    @if(!empty($boundAdmin))
                        <div><strong>{{ $boundAdmin->name }}</strong> <span class="badge cyan">Verified</span></div>
                        <div style="color:var(--muted)">{{ $boundAdmin->email }}</div>
                        @if(!empty($latestInvite))
                            <div>
                                Invitation:
                                <span class="badge {{ $latestInvite->used_at ? 'green' : ($latestInvite->delivery_status === 'failed' ? 'rose' : 'amber') }}">
                                    {{ $latestInvite->used_at ? 'Activated' : ucfirst($latestInvite->delivery_status) }}
                                </span>
                            </div>
                        @endif
                        <button type="submit" form="retry-invite-form" class="button secondary" style="min-height:34px;font-size:12px">
                            Resend / Retry Admin Invitation
                        </button>
                    @else
                        <div class="badge rose">No verified School Admin bound</div>
                        <small style="color:var(--muted)">Security reset is blocked until a School Admin is assigned to this school.</small>
                    @endif
                </div>
            </section>

            <section class="card">
                <header class="card-header"><div><h2>Quick Actions</h2></div></header>
                <div class="card-body" style="display:grid;gap:8px">
                    <a class="button secondary" href="{{ route('platform.schools.analytics', $school->id) }}"><x-erp-icon name="chart"/> View Analytics</a>
                    <a class="button secondary" href="{{ route('platform.schools.backups', $school->id) }}"><x-erp-icon name="database"/> Manage Backups</a>
                    <a class="button secondary" href="{{ route('platform.schools.explorer', $school->id) }}"><x-erp-icon name="grid"/> Open Data Explorer</a>
                    <a class="button secondary" href="{{ route('platform.schools.billing', $school->id) }}"><x-erp-icon name="wallet"/> Manage Billing</a>
                </div>
            </section>
        </aside>
    </div>
</form>
<form id="retry-invite-form" method="post" action="{{ route('platform.schools.retry-invite', $school->id) }}" style="display:none">@csrf</form>

<script>
document.querySelectorAll('[data-mod-toggle]').forEach(btn => {
    btn.addEventListener('click', () => {
        const check = btn.dataset.modToggle === 'all';
        document.querySelectorAll('#module-overrides-grid input[type="checkbox"]').forEach(cb => cb.checked = check);
    });
});
document.getElementById('firebase-toggle')?.addEventListener('change', (e) => {
    const el = document.getElementById('firebase-fields');
    if (el) el.hidden = !e.target.checked;
});
document.getElementById('custom-app-toggle')?.addEventListener('change', (e) => {
    const el = document.getElementById('custom-app-fields');
    if (el) el.hidden = !e.target.checked;
});
document.querySelectorAll('.design-card input[type="radio"]').forEach(radio => {
    radio.addEventListener('change', () => {
        document.querySelectorAll('.design-card').forEach(c => c.classList.remove('selected'));
        radio.closest('.design-card')?.classList.add('selected');
    });
});
</script>
@endsection
