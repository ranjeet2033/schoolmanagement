@extends('erp.layout')
@section('title', 'Settings Command Center')
@section('content')
@php
    $navGroups = [
        'LOOK & FEEL' => [
            'appearance' => ['Appearance', 'edit'],
            'display-size' => ['Display Size', 'grid'],
            'app-branding' => ['App Branding', 'shield'],
            'academic-wording' => ['Academic Wording', 'book'],
            'dashboard-themes' => ['Dashboard Themes', 'layers'],
        ],
        'PLATFORM' => [
            'general' => ['General', 'settings'],
            'registration' => ['Registration & Security', 'lock'],
            'subscriptions' => ['Subscriptions', 'calendar'],
            'billing-tax' => ['Billing & Tax', 'wallet'],
            'app-distribution' => ['App Distribution', 'download'],
            'payment-settings' => ['Payment Settings', 'file'],
            'menu-builder' => ['Menu Builder', 'menu'],
            'roles' => ['Platform Roles', 'users'],
        ],
        'PAYMENTS & MESSAGING' => [
            'payment-gateways' => ['Payment Gateways', 'wallet'],
            'whatsapp-gateway' => ['WhatsApp Gateway', 'mail'],
            'sms-gateways' => ['SMS Gateways', 'bell'],
            'notifications' => ['Push Notifications', 'bell'],
            'face-vectors' => ['Face Vectors', 'user'],
        ],
    ];
    $allowedThemes = json_decode($settings['allowed_dashboard_themes'] ?? '[]', true) ?: ['Classic Dashboard', 'Action V2 (Clean)', 'Command Center (Warm ERP)'];
@endphp

<div class="cmd-center">
    <aside class="cmd-nav">
        <div style="display:flex;align-items:center;gap:10px;padding:6px 10px 12px;border-bottom:1px solid var(--line);margin-bottom:8px">
            <span class="tile-icon" style="background:#4f46e5;color:#fff;width:34px;height:34px"><x-erp-icon name="settings"/></span>
            <div><strong style="display:block;font-size:14px">Settings</strong><small style="font-size:10px;color:var(--muted);letter-spacing:.08em">COMMAND CENTER</small></div>
        </div>
        <a class="cmd-nav-item {{ $section === 'overview' ? 'active' : '' }}" href="{{ route('platform.settings', ['section' => 'overview']) }}">
            <span><x-erp-icon name="grid" style="width:14px;height:14px;margin-right:6px"/> Overview</span>
        </a>
        @foreach($navGroups as $groupName => $items)
            <div class="cmd-nav-group">{{ $groupName }}</div>
            @foreach($items as $key => [$label, $icon])
                <a class="cmd-nav-item {{ $section === $key ? 'active' : '' }}" href="{{ route('platform.settings', ['section' => $key]) }}">
                    <span><x-erp-icon :name="$icon" style="width:14px;height:14px;margin-right:6px"/> {{ $label }}</span>
                </a>
            @endforeach
        @endforeach
    </aside>

    <div class="cmd-body">
        @if($section === 'overview')
            <div class="cmd-head" style="align-items:center">
                <div>
                    <h2 style="font-size:21px;margin:0">Everything, in one place</h2>
                    <p style="color:var(--muted);margin:4px 0 0;font-size:13px">Configure your whole platform from one panel — common settings save here, advanced tools open their workspace.</p>
                </div>
                <div class="row-actions" style="gap:8px">
                    <div class="cmd-stat-pill"><strong>18</strong><small>SECTIONS</small></div>
                    <div class="cmd-stat-pill"><strong>15</strong><small>EDIT HERE</small></div>
                    <div class="cmd-stat-pill"><strong>3</strong><small>WORKSPACES</small></div>
                </div>
            </div>

            <div class="card card-body" style="margin-bottom:20px;display:flex;align-items:center;justify-content:space-between;gap:18px;flex-wrap:wrap">
                <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap">
                    <div class="donut" style="width:66px;height:66px;background:conic-gradient(#d97706 77%, var(--line) 0)">
                        <div class="donut-inner" style="width:48px;height:48px"><strong style="font-size:13.5px">77%</strong></div>
                    </div>
                    <div>
                        <strong style="display:block;font-size:15px">Setup 77% complete</strong>
                        <small style="color:var(--muted)">10 of 13 key integrations configured.</small>
                        <div class="row-actions" style="margin-top:8px;gap:6px">
                            <span class="badge amber">NEEDS ATTENTION</span>
                            <a href="{{ route('platform.settings', ['section' => 'billing-tax']) }}" class="badge gray">Billing &amp; Tax →</a>
                            <a href="{{ route('platform.settings', ['section' => 'notifications']) }}" class="badge gray">Push Notifications →</a>
                            <a href="{{ route('platform.settings', ['section' => 'whatsapp-gateway']) }}" class="badge gray">Meta / DLT Config →</a>
                        </div>
                    </div>
                </div>
                <a href="{{ route('platform.settings.general') }}" class="button secondary" style="font-size:12px">Open General Settings →</a>
            </div>

            <strong style="display:block;font-size:11px;letter-spacing:.08em;color:var(--muted);margin-bottom:10px">QUICK SETUP</strong>
            <div class="grid-2" style="gap:12px;margin-bottom:18px">
                @foreach([
                    ['appearance', 'Appearance', 'Dashboard theme, dark mode, sidebar & navbar styling.', 'edit', 'blue'],
                    ['app-branding', 'App Branding', 'White-label the mobile apps — name, logo and brand palette.', 'shield', 'cyan'],
                    ['general', 'General', 'Platform name, footer, default currency and country.', 'settings', 'teal'],
                    ['registration', 'Registration & Security', 'Email/OTP verification, captcha and face login.', 'lock', 'violet'],
                    ['payment-gateways', 'Payment Gateways', 'Configure the payment gateways schools use to collect fees.', 'wallet', 'blue'],
                    ['whatsapp-gateway', 'WhatsApp Gateway', 'Platform WhatsApp API URL, key and sender for OTP & alerts.', 'mail', 'green'],
                    ['roles', 'Platform Roles', 'Create custom roles and control module permissions.', 'users', 'amber'],
                    ['notifications', 'Push Notifications', 'Configure Firebase (FCM) keys for real-time alerts.', 'bell', 'rose'],
                ] as [$secKey, $title, $desc, $ico, $col])
                    <a href="{{ route('platform.settings', ['section' => $secKey]) }}" class="card card-body cmd-quick-card">
                        <span class="tile-icon {{ $col }}"><x-erp-icon :name="$ico"/></span>
                        <div style="flex:1;min-width:0">
                            <strong style="display:block;font-size:13.5px">{{ $title }}</strong>
                            <small style="display:block;color:var(--muted);margin-top:2px;line-height:1.4">{{ $desc }}</small>
                        </div>
                        <span style="color:var(--muted);font-size:16px">›</span>
                    </a>
                @endforeach
            </div>

            <div class="card card-body" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px">
                <span style="font-size:12px;font-weight:700;color:var(--muted)">MORE WORKSPACES</span>
                <div class="row-actions" style="gap:6px;flex-wrap:wrap">
                    <a href="{{ route('platform.settings', ['section' => 'menu-builder']) }}" class="badge cyan">Menu Builder</a>
                    <a href="{{ route('platform.settings', ['section' => 'subscriptions']) }}" class="badge gray">Subscriptions</a>
                    <a href="{{ route('platform.settings', ['section' => 'app-distribution']) }}" class="badge gray">App Distribution</a>
                    <a href="{{ route('platform.settings', ['section' => 'face-vectors']) }}" class="badge gray">Face Vectors</a>
                </div>
            </div>

            <style>
            .cmd-stat-pill{display:grid;place-items:center;min-width:86px;padding:9px 12px;border:1px solid var(--line);border-radius:10px;background:var(--canvas);text-align:center}
            .cmd-stat-pill strong{font-size:17px;line-height:1.1;color:var(--ink)}
            .cmd-stat-pill small{font-size:9.5px;font-weight:700;color:var(--muted);letter-spacing:.05em;margin-top:3px}
            .cmd-quick-card{display:flex;align-items:center;gap:14px;transition:border-color .15s,box-shadow .15s,transform .15s}
            .cmd-quick-card:hover{border-color:var(--accent);box-shadow:0 8px 20px rgba(15,23,42,.06);transform:translateY(-1px)}
            </style>

        @elseif($section === 'appearance')
            <div class="cmd-head"><div><h2>Appearance</h2><p style="color:var(--muted)">Theme presets, dark mode, sidebar &amp; navbar styling and public brand colors.</p></div></div>
            <form method="post" action="{{ route('platform.settings.save') }}" style="display:grid;gap:16px">
                @csrf
                <input type="hidden" name="_section" value="appearance">
                <input type="hidden" name="_toggles" value="fixed_sidebar,mini_sidebar,colorful_icons,dark_mode">

                <section class="card">
                    <header class="card-header" style="min-height:48px">
                        <div style="display:flex;align-items:center;gap:8px"><x-erp-icon name="edit" style="color:#0284c7;width:16px;height:16px"/><h3 style="margin:0;font-size:14px">Theme Preset</h3></div>
                    </header>
                    <div class="card-body">
                        <div class="preset-grid" style="margin-bottom:0">
                            @foreach([['Default', '#ea580c', '#1e293b'], ['Ocean', '#0284c7', '#0f172a'], ['Royal', '#7c3aed', '#1e1b4b'], ['Custom', '#94a3b8', '#334155']] as [$pName, $topC, $botC])
                                <label class="preset-box">
                                    <input type="radio" name="appearance_preset" value="{{ $pName }}" @checked(($settings['appearance_preset'] ?? 'Default') === $pName) style="display:none">
                                    <div class="preset-bars"><div style="background:{{ $topC }}"></div><div style="background:{{ $botC }}"></div></div>
                                    {{ $pName }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                </section>

                <div class="grid-2" style="align-items:stretch;gap:16px">
                    <section class="card">
                        <header class="card-header" style="min-height:48px">
                            <div style="display:flex;align-items:center;gap:8px"><x-erp-icon name="grid" style="width:16px;height:16px;color:var(--accent)"/><h3 style="margin:0;font-size:14px">Layout</h3></div>
                        </header>
                        <div class="card-body">
                            <div class="form-grid" style="grid-template-columns:1fr;gap:12px;margin:0">
                                <label>Sidebar Theme<select name="sidebar_theme"><option @selected(($settings['sidebar_theme'] ?? '')==='Dark Professional')>Dark Professional</option><option @selected(($settings['sidebar_theme'] ?? '')==='Light Slate')>Light Slate</option></select></label>
                                <label>Navbar Variant<select name="navbar_variant"><option @selected(($settings['navbar_variant'] ?? '')==='Clean White')>Clean White</option><option @selected(($settings['navbar_variant'] ?? '')==='Tinted')>Tinted</option></select></label>
                                <label class="toggle-row"><span>Fixed sidebar</span><input type="checkbox" class="erp-switch" name="fixed_sidebar" value="1" @checked(($settings['fixed_sidebar'] ?? '1') === '1')></label>
                                <label class="toggle-row"><span>Sidebar mini on collapse</span><input type="checkbox" class="erp-switch" name="mini_sidebar" value="1" @checked(($settings['mini_sidebar'] ?? '1') === '1')></label>
                                <label class="toggle-row"><span>Colorful menu icons</span><input type="checkbox" class="erp-switch" name="colorful_icons" value="1" @checked(($settings['colorful_icons'] ?? '1') === '1')></label>
                            </div>
                        </div>
                    </section>
                    <section class="card">
                        <header class="card-header" style="min-height:48px">
                            <div style="display:flex;align-items:center;gap:8px"><x-erp-icon name="badge" style="width:16px;height:16px;color:var(--accent)"/><h3 style="margin:0;font-size:14px">Colors</h3></div>
                        </header>
                        <div class="card-body" style="display:grid;gap:14px;align-content:start">
                            <label class="toggle-row">
                                <span>🌙 <strong>System Dark Mode</strong><small style="display:block;color:var(--muted);font-weight:500">Use dark canvas &amp; cards platform-wide</small></span>
                                <input type="checkbox" class="erp-switch" name="dark_mode" value="1" @checked(($settings['dark_mode'] ?? '0') === '1')>
                            </label>
                            <div class="grid-2" style="gap:10px">
                                @foreach([
                                    ['public_primary', 'Public Primary', $settings['public_primary'] ?? '#ea580c'],
                                    ['public_accent',  'Public Accent',  $settings['public_accent']  ?? '#ffffff'],
                                    ['custom_primary', 'Custom Primary', $settings['custom_primary'] ?? '#7c3aed'],
                                    ['custom_sidebar', 'Custom Sidebar', $settings['custom_sidebar'] ?? '#1d2937'],
                                ] as [$cName, $cLabel, $cVal])
                                    <label style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 10px;border:1px solid var(--line);border-radius:8px;cursor:pointer;background:var(--canvas)">
                                        <span style="min-width:0">
                                            <strong style="display:block;font-size:12px">{{ $cLabel }}</strong>
                                            <code style="font-size:11px;color:var(--muted)">{{ strtoupper($cVal) }}</code>
                                        </span>
                                        <input type="color" name="{{ $cName }}" value="{{ $cVal }}" style="width:36px;height:32px;padding:2px;border:1px solid var(--line);border-radius:6px;background:var(--panel);cursor:pointer;flex-shrink:0">
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </section>
                </div>
                <div style="text-align:right"><button type="submit" class="button btn-cyan"><x-erp-icon name="check"/> Apply changes</button></div>
            </form>

        @elseif($section === 'display-size')
            <div class="cmd-head"><div><h2>Display Size</h2><p style="color:var(--muted)">Default screen size and spacing for every school.</p></div></div>
            <form method="post" action="{{ route('platform.settings.save') }}" class="card card-body">
                @csrf
                <input type="hidden" name="_section" value="display-size">
                <input type="hidden" name="_toggles" value="lock_display_size">
                <strong style="font-size:12px">Size</strong>
                <div class="size-pills">
                    @foreach(['Default', 'Fit screen', '80%', '85%', '90%', '110%'] as $sz)
                        <label class="size-pill"><input type="radio" name="display_size" value="{{ $sz }}" @checked(($settings['display_size'] ?? 'Default') === $sz) style="margin-right:5px">{{ $sz }}</label>
                    @endforeach
                </div>
                <strong style="font-size:12px">Spacing</strong>
                <div class="size-pills">
                    @foreach(['Default', 'Compact'] as $sp)
                        <label class="size-pill"><input type="radio" name="display_spacing" value="{{ $sp }}" @checked(($settings['display_spacing'] ?? 'Default') === $sp) style="margin-right:5px">{{ $sp }}</label>
                    @endforeach
                </div>
                <label class="toggle-row" style="margin-bottom:14px"><span>Lock for everyone — schools and users can't change it</span><input type="checkbox" name="lock_display_size" value="1" @checked(($settings['lock_display_size'] ?? '0') === '1')></label>
                <div style="text-align:right"><button type="submit" class="button btn-cyan">Apply changes</button></div>
            </form>

        @elseif($section === 'app-branding')
            <div class="cmd-head"><div><h2>App Branding</h2><p style="color:var(--muted)">White-label the parent, staff &amp; driver mobile apps with your own identity.</p></div></div>
            <form method="post" action="{{ route('platform.settings.save') }}">
                @csrf
                <input type="hidden" name="_section" value="app-branding">
                <input type="hidden" name="_toggles" value="dynamic_app_branding">
                <section class="card card-body" style="margin-bottom:14px">
                    <label class="toggle-row" style="margin-bottom:12px"><span><strong>Enable dynamic branding</strong><small style="display:block;color:var(--muted)">When off, apps use the built-in default brand.</small></span><input type="checkbox" name="dynamic_app_branding" value="1" @checked(($settings['dynamic_app_branding'] ?? '1') === '1')></label>
                    <div class="form-grid" style="grid-template-columns:1fr">
                        <label>App Name (max 40 chars)<input type="text" name="mobile_app_name" value="{{ $settings['mobile_app_name'] ?? 'Multi School ERP v3.8' }}"></label>
                    </div>
                </section>
                <section class="card card-body">
                    <h3 style="margin:0 0 10px;font-size:14px">Brand Palette</h3>
                    <div class="form-grid" style="grid-template-columns:repeat(4,1fr)">
                        <label>Primary<input type="color" name="brand_primary" value="{{ $settings['brand_primary'] ?? '#7f1d1d' }}" style="height:40px"></label>
                        <label>Secondary<input type="color" name="brand_secondary" value="{{ $settings['brand_secondary'] ?? '#b91c1c' }}" style="height:40px"></label>
                        <label>Tertiary<input type="color" name="brand_tertiary" value="{{ $settings['brand_tertiary'] ?? '#ca8a04' }}" style="height:40px"></label>
                        <label>Accent<input type="color" name="brand_accent" value="{{ $settings['brand_accent'] ?? '#ef4444' }}" style="height:40px"></label>
                    </div>
                    <div style="text-align:right"><button type="submit" class="button btn-cyan">Save branding</button></div>
                </section>
            </form>

        @elseif($section === 'academic-wording')
            <div class="cmd-head"><div><h2>Academic Wording</h2><p style="color:var(--muted)">Lets a school call a Class a Year, Grade or Course, and a Section a Form or Stream.</p></div></div>
            <form method="post" action="{{ route('platform.settings.save') }}" class="card card-body">
                @csrf
                <input type="hidden" name="_section" value="academic-wording">
                <input type="hidden" name="_toggles" value="enable_custom_wording">
                <label class="toggle-row" style="margin-bottom:14px"><span>Enable custom academic wording</span><input type="checkbox" name="enable_custom_wording" value="1" @checked(($settings['enable_custom_wording'] ?? '1') === '1')></label>
                <div class="form-grid" style="grid-template-columns:1fr">
                    <label>Platform Default
                        <select name="default_academic_wording">
                            @foreach(['Indian / CBSE (default) — Class / Section / Subject', 'International — Grade / Stream / Learning Area', 'Higher Ed — Course / Batch / Module'] as $w)
                                <option @selected(($settings['default_academic_wording'] ?? '') === $w)>{{ $w }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <strong style="display:block;font-size:13px;margin:12px 0 8px">Schools on Platform</strong>
                <div class="table-wrap" style="border:1px solid var(--line);border-radius:8px;margin-bottom:14px">
                    <table><thead><tr><th>School</th><th>Vocabulary</th></tr></thead><tbody>
                        @foreach($schools as $s)<tr><td>{{ $s->name }}</td><td style="color:#db2777;font-family:monospace">Class / Section / Subject</td></tr>@endforeach
                    </tbody></table>
                </div>
                <div style="text-align:right"><button type="submit" class="button btn-cyan">Save Wording Settings</button></div>
            </form>

        @elseif($section === 'dashboard-themes')
            <div class="cmd-head"><div><h2>Dashboard Themes</h2><p style="color:var(--muted)">Which dashboard color themes schools may pick, and the default.</p></div></div>
            <form method="post" action="{{ route('platform.settings.save') }}" class="card">
                @csrf
                <input type="hidden" name="_section" value="dashboard-themes">
                <header class="card-header" style="min-height:50px">
                    <div style="display:flex;align-items:center;gap:8px"><x-erp-icon name="layers" style="width:16px;height:16px;color:#0284c7"/><h3 style="margin:0;font-size:14px">Dashboard Theme Settings</h3></div>
                </header>
                <div class="card-body">
                    <strong style="display:block;font-size:13.5px;margin-bottom:4px">Allowed Dashboard Themes</strong>
                    <p style="font-size:12px;color:var(--muted);margin:0 0 14px">Tick the dashboard styles schools may choose in their own settings. Greyed-out cards are hidden from every school.</p>

                    @php
                        $themeDefs = [
                            ['Classic Dashboard (Legacy)', '#1d2937', '#f8fafc', ['#0ea5e9', '#16a34a', '#f59e0b', '#7c3aed']],
                            ['Action V2 (Clean)', '#0f172a', '#ffffff', ['#e2e8f0', '#cbd5e1', '#94a3b8', '#e2e8f0']],
                            ['Action V2 (Colorful)', '#312e81', '#fefce8', ['#f97316', '#06b6d4', '#ec4899', '#10b981']],
                            ['Action V3 (Smart Auto-Arrange)', '#1e293b', '#f0f9ff', ['#3b82f6', '#8b5cf6', '#14b8a6', '#f43f5e']],
                            ['Mac OS Style (Informative & Active)', '#1e1b4b', '#f1f5f9', ['#0284c7', '#22c55e', '#eab308', '#ef4444']],
                            ['Futuristic Command Center (Extreme Data)', '#090d16', '#0f172a', ['#06b6d4', '#3b82f6', '#a855f7', '#22d3ee']],
                            ['Analytics Pro (Light & Colorful)', '#0284c7', '#ffffff', ['#6366f1', '#10b981', '#f59e0b', '#0ea5e9']],
                            ['Executive Pro (All-in-one Premium)', '#18181b', '#fafafa', ['#dc2626', '#2563eb', '#059669', '#7c3aed']],
                        ];
                    @endphp

                    <div class="grid-4" style="gap:12px;margin-bottom:16px">
                        @foreach($themeDefs as [$thName, $sideC, $bgC, $bars])
                            @php $checked = in_array($thName, $allowedThemes) || in_array(str_replace([' (Legacy)', ' (Extreme Data)', ' (Light & Colorful)', ' (All-in-one Premium)'], '', $thName), $allowedThemes); @endphp
                            <label class="theme-pick-card {{ $checked ? 'is-allowed' : 'is-disabled' }}">
                                <div class="theme-mini-ui" style="background:{{ $bgC }}">
                                    <span class="theme-mini-side" style="background:{{ $sideC }}"></span>
                                    <div class="theme-mini-body">
                                        <div class="theme-mini-top"></div>
                                        <div class="theme-mini-bars">
                                            @foreach($bars as $bColor)<span style="background:{{ $bColor }}"></span>@endforeach
                                        </div>
                                        <div class="theme-mini-chart"></div>
                                    </div>
                                </div>
                                <strong style="display:block;font-size:11.5px;line-height:1.35;min-height:32px">{{ $thName }}</strong>
                                <span style="display:inline-flex;align-items:center;gap:5px;font-size:11.5px;font-weight:700;color:#0284c7;margin-top:6px">
                                    <input type="checkbox" name="allowed_dashboard_themes[]" value="{{ $thName }}" @checked($checked) onchange="this.closest('.theme-pick-card').classList.toggle('is-allowed', this.checked); this.closest('.theme-pick-card').classList.toggle('is-disabled', !this.checked);">
                                    Allowed
                                </span>
                            </label>
                        @endforeach
                    </div>

                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;padding-top:12px;border-top:1px solid var(--line)">
                        <label style="display:flex;align-items:center;gap:8px;font-size:12.5px;font-weight:650">
                            <span>Default Theme:</span>
                            <select name="default_dashboard_theme" style="min-height:34px;border:1px solid #cbd8e1;border-radius:7px;padding:4px 8px">
                                @foreach($themeDefs as [$thName])
                                    <option value="{{ $thName }}" @selected(($settings['default_dashboard_theme'] ?? 'Classic Dashboard (Legacy)') === $thName)>{{ $thName }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button type="submit" class="button btn-cyan"><x-erp-icon name="check"/> Save Allowed Themes</button>
                    </div>
                </div>
            </form>
            <style>
            .theme-pick-card{border:1.5px solid #cbd8e1;border-radius:10px;padding:10px;text-align:center;cursor:pointer;background:#fff;transition:border-color .15s,opacity .15s,filter .15s}
            .theme-pick-card.is-allowed{border-color:#0284c7;box-shadow:0 4px 12px rgba(2,132,199,.10)}
            .theme-pick-card.is-disabled{opacity:.55;filter:grayscale(.65)}
            .theme-mini-ui{height:76px;border:1px solid #e2e8f0;border-radius:6px;display:flex;overflow:hidden;margin-bottom:8px}
            .theme-mini-side{width:22%;height:100%}
            .theme-mini-body{flex:1;padding:6px;display:grid;gap:5px;align-content:start}
            .theme-mini-top{height:6px;width:55%;background:#cbd5e1;border-radius:3px}
            .theme-mini-bars{display:grid;grid-template-columns:repeat(4,1fr);gap:3px}
            .theme-mini-bars span{height:12px;border-radius:3px}
            .theme-mini-chart{height:24px;background:rgba(148,163,184,.18);border-radius:4px}
            </style>

        @elseif($section === 'general')
            <div class="cmd-head"><div><h2>General</h2><p style="color:var(--muted)">Platform identity, footer and default currency shown across the system.</p></div></div>
            <form method="post" action="{{ route('platform.settings.save') }}">
                @csrf
                <input type="hidden" name="_section" value="general">
                <section class="card card-body" style="margin-bottom:14px">
                    <h3 style="margin:0 0 10px;font-size:14px">Platform Identity</h3>
                    <div class="form-grid" style="grid-template-columns:1fr">
                        <label>Platform Name<input type="text" name="platform_name" value="{{ $settings['platform_name'] ?? 'Multi School ERP v3.8' }}"></label>
                        <label>Footer Text<input type="text" name="footer_text" value="{{ $settings['footer_text'] ?? 'Projectworlds Multi School ERP v3.8' }}"></label>
                    </div>
                </section>
                <section class="card card-body">
                    <h3 style="margin:0 0 10px;font-size:14px">Locale &amp; Currency</h3>
                    <div class="form-grid" style="grid-template-columns:repeat(3,1fr)">
                        <label>Country<input type="text" name="country" value="{{ $settings['country'] ?? 'IN' }}"></label>
                        <label>Currency Code<input type="text" name="currency_code" value="{{ $settings['currency_code'] ?? 'INR' }}"></label>
                        <label>Currency Symbol<input type="text" name="currency_symbol" value="{{ $settings['currency_symbol'] ?? '₹' }}"></label>
                    </div>
                    <div style="text-align:right"><button type="submit" class="button btn-cyan">Save settings</button></div>
                </section>
            </form>

        @elseif($section === 'registration')
            <div class="cmd-head"><div><h2>Registration &amp; Security</h2><p style="color:var(--muted)">Verification, CAPTCHA, two-factor OTP, and biometric face login.</p></div></div>
            <form method="post" action="{{ route('platform.settings.save') }}" class="card card-body">
                @csrf
                <input type="hidden" name="_section" value="registration">
                <input type="hidden" name="_toggles" value="enable_email_verification,enable_wa_otp,enable_math_captcha,require_2fa_otp,enable_passwordless_otp,enable_face_login">
                <div style="display:grid;gap:10px;margin-bottom:14px">
                    @foreach([
                        ['enable_email_verification', 'Enable Email Verification', 'Sends a verification link to the admin email after registration.'],
                        ['enable_wa_otp', 'Enable WhatsApp OTP Verification', 'Sends a 6-digit OTP via WhatsApp to verify phone numbers.'],
                        ['enable_math_captcha', 'Enable Math Captcha', 'Adds a simple math question to prevent bot registrations.'],
                        ['require_2fa_otp', 'Require an OTP after the password', 'Two-factor login via WhatsApp/SMS OTP for school users.'],
                        ['enable_passwordless_otp', 'Show "Sign in with OTP" on the login page', 'Offers OTP as an alternative to the password.'],
                        ['enable_face_login', 'Enable Face Login (Biometric)', 'Allows users to login using face recognition from mobile or web.'],
                    ] as [$k, $t, $d])
                        <label class="toggle-row"><span><strong>{{ $t }}</strong><small style="display:block;color:var(--muted)">{{ $d }}</small></span><input type="checkbox" name="{{ $k }}" value="1" @checked(($settings[$k] ?? '0') === '1')></label>
                    @endforeach
                </div>
                <div style="text-align:right"><button type="submit" class="button btn-cyan">Save Security Settings</button></div>
            </form>

        @elseif($section === 'subscriptions')
            <div class="cmd-head"><div><h2>Subscriptions</h2><p style="color:var(--muted)">Renewal reminders, grace period and multi-channel billing alerts.</p></div></div>
            <form method="post" action="{{ route('platform.settings.save') }}" class="card card-body">
                @csrf
                <input type="hidden" name="_section" value="subscriptions">
                <input type="hidden" name="_toggles" value="multi_channel_reminders">
                <div class="form-grid" style="grid-template-columns:1fr 1fr">
                    <label>Reminder Intervals (Days before expiry)<input type="text" name="reminder_intervals" value="{{ $settings['reminder_intervals'] ?? '7, 3, 1' }}"></label>
                    <label>Grace Period (Days after expiry)<input type="number" name="grace_period_days" value="{{ $settings['grace_period_days'] ?? '7' }}"></label>
                </div>
                <label class="toggle-row" style="margin-bottom:14px"><span>Enable SMS/WhatsApp reminders for renewals</span><input type="checkbox" name="multi_channel_reminders" value="1" @checked(($settings['multi_channel_reminders'] ?? '1') === '1')></label>
                <div style="text-align:right"><button type="submit" class="button btn-cyan">Save Subscriptions</button></div>
            </form>

        @elseif($section === 'billing-tax')
            <div class="cmd-head"><div><h2>Billing &amp; Tax</h2><p style="color:var(--muted)">Legal business identity and GST/VAT tax registration printed on platform invoices.</p></div></div>
            <form method="post" action="{{ route('platform.settings.save') }}" class="card card-body">
                @csrf
                <input type="hidden" name="_section" value="billing-tax">
                <div class="form-grid" style="grid-template-columns:1fr 1fr">
                    <label style="grid-column:1/-1">Legal Business Name *<input type="text" name="legal_business_name" value="{{ $settings['legal_business_name'] ?? 'Multi School ERP v3.8' }}"></label>
                    <label style="grid-column:1/-1">Registered Address<textarea name="registered_address" rows="2">{{ $settings['registered_address'] ?? '' }}</textarea></label>
                    <label>City<input type="text" name="billing_city" value="{{ $settings['billing_city'] ?? '' }}"></label>
                    <label>PIN / Postal Code<input type="text" name="billing_pin" value="{{ $settings['billing_pin'] ?? '' }}"></label>
                    <label>Country Code *<input type="text" name="billing_country" value="{{ $settings['billing_country'] ?? 'IN' }}"></label>
                    <label>Billing Email<input type="email" name="billing_email" value="{{ $settings['billing_email'] ?? 'accounts@yourcompany.com' }}"></label>
                    <label>Tax Number Type<select name="tax_type"><option>GSTIN</option><option>VAT</option><option>TRN</option></select></label>
                    <label>Tax Number<input type="text" name="tax_number" value="{{ $settings['tax_number'] ?? '' }}" placeholder="e.g. 27AAPFU0939F1ZV"></label>
                    <label>PAN (optional)<input type="text" name="pan_number" value="{{ $settings['pan_number'] ?? '' }}"></label>
                    <label>SAC / HSN Code<input type="text" name="sac_code" value="{{ $settings['sac_code'] ?? '' }}"></label>
                </div>
                <div style="text-align:right"><button type="submit" class="button btn-cyan">Save billing details</button></div>
            </form>

        @elseif($section === 'payment-settings')
            <div class="cmd-head"><div><h2>Payment Settings</h2><p style="color:var(--muted)">Platform payment mode (sandbox/live) and default currency.</p></div></div>
            <form method="post" action="{{ route('platform.settings.save') }}" class="card card-body">
                @csrf
                <input type="hidden" name="_section" value="payment-settings">
                <div class="form-grid" style="grid-template-columns:1fr">
                    <label>Default Currency for Subscriptions<select name="default_currency"><option @selected(($settings['default_currency'] ?? '')==='INR (₹)')>INR (₹)</option><option @selected(($settings['default_currency'] ?? '')==='USD ($)')>USD ($)</option></select></label>
                    <label>Platform Payment Mode<select name="payment_mode"><option @selected(($settings['payment_mode'] ?? '')==='Live (Accept Real Payments)')>Live (Accept Real Payments)</option><option @selected(($settings['payment_mode'] ?? '')==='Sandbox (Test Mode)')>Sandbox (Test Mode)</option></select></label>
                </div>
                <div style="text-align:right"><button type="submit" class="button btn-cyan">Save Payments</button></div>
            </form>

        @elseif($section === 'whatsapp-gateway')
            <div class="cmd-head"><div><h2>WhatsApp Gateway</h2><p style="color:var(--muted)">Platform WhatsApp API URL, key and sender for OTP &amp; alerts.</p></div></div>
            <form method="post" action="{{ route('platform.settings.save') }}" class="card card-body">
                @csrf
                <input type="hidden" name="_section" value="whatsapp-gateway">
                <div class="form-grid" style="grid-template-columns:1fr 1fr">
                    <label style="grid-column:1/-1">WhatsApp API URL<input type="url" name="wa_api_url" value="{{ $settings['wa_api_url'] ?? 'https://sendwapi.com/send-message' }}"></label>
                    <label>API Key<input type="text" name="wa_api_key" value="{{ $settings['wa_api_key'] ?? '' }}" placeholder="Enter API key"></label>
                    <label>Sender Number<input type="text" name="wa_sender" value="{{ $settings['wa_sender'] ?? '' }}" placeholder="e.g. 919165003741"></label>
                </div>
                <div style="text-align:right"><button type="submit" class="button btn-cyan">Save WhatsApp Settings</button></div>
            </form>

        @elseif($section === 'notifications')
            <div class="cmd-head">
                <div><h2>Push Notifications (FCM)</h2><p style="color:var(--muted)">Configure Firebase Cloud Messaging for real-time mobile &amp; web notifications.</p></div>
                <a href="{{ route('platform.settings.general', ['tab' => 'push-notifications']) }}" class="button secondary">Open in General Settings →</a>
            </div>
            <form method="post" action="{{ route('platform.settings.save') }}">
                @csrf
                <input type="hidden" name="_section" value="push-notifications">
                <input type="hidden" name="_toggles" value="fcm_enabled">
                <label class="toggle-row" style="margin-bottom:14px"><span><strong>Enable FCM Platform Wide</strong></span><input type="checkbox" name="fcm_enabled" value="1" @checked(($settings['fcm_enabled'] ?? '1') === '1')></label>
                <div class="form-grid" style="grid-template-columns:1fr 1fr">
                    <label>API Key *<input type="text" name="fcm_api_key" value="{{ $settings['fcm_api_key'] ?? '' }}"></label>
                    <label>App ID *<input type="text" name="fcm_app_id" value="{{ $settings['fcm_app_id'] ?? '' }}"></label>
                    <label>Project ID *<input type="text" name="fcm_project_id" value="{{ $settings['fcm_project_id'] ?? '' }}"></label>
                    <label>Messaging Sender ID *<input type="text" name="fcm_sender_id" value="{{ $settings['fcm_sender_id'] ?? '' }}"></label>
                    <label>Staff App ID (Optional)<input type="text" name="fcm_staff_app_id" value="{{ $settings['fcm_staff_app_id'] ?? '' }}"></label>
                    <label>Driver App ID (Optional)<input type="text" name="fcm_driver_app_id" value="{{ $settings['fcm_driver_app_id'] ?? '' }}"></label>
                </div>
                <div style="text-align:right"><button type="submit" class="button btn-cyan">Save FCM Settings</button></div>
            </form>

        @elseif($section === 'app-distribution')
            <div class="cmd-head">
                <div><h2>App Distribution</h2><p style="color:var(--muted)">Manage Android, iOS, and Desktop app download links and store visibility.</p></div>
            </div>
            <form method="post" action="{{ route('platform.settings.save') }}" style="display:grid;gap:14px">
                @csrf
                <input type="hidden" name="_section" value="app-distribution">
                <input type="hidden" name="_toggles" value="app_downloads_enabled,show_apps_parents,show_apps_staff">
                <label class="toggle-row"><span><strong>Enable App Download Links</strong><small style="display:block;color:var(--muted);font-weight:500">Show mobile &amp; desktop download banners in school portals</small></span><input type="checkbox" class="erp-switch" name="app_downloads_enabled" value="1" @checked(($settings['app_downloads_enabled'] ?? '1') === '1')></label>
                <div class="form-grid" style="grid-template-columns:1fr 1fr">
                    <label>Android Version<input type="text" name="android_app_version" value="{{ $settings['android_app_version'] ?? '3.8.0' }}"></label>
                    <label>Android Play Store / APK URL<input type="url" name="android_app_url" value="{{ $settings['android_app_url'] ?? '' }}" placeholder="https://play.google.com/store/apps/..."></label>
                    <label>iOS App Store URL<input type="url" name="ios_app_url" value="{{ $settings['ios_app_url'] ?? '' }}" placeholder="https://apps.apple.com/app/..."></label>
                    <label>Windows / Desktop Installer URL<input type="url" name="windows_app_url" value="{{ $settings['windows_app_url'] ?? '' }}" placeholder="https://cdn.example.com/setup.exe"></label>
                </div>
                <div class="grid-2" style="gap:10px">
                    <label class="toggle-row"><span>Show to Parents &amp; Students</span><input type="checkbox" class="erp-switch" name="show_apps_parents" value="1" @checked(($settings['show_apps_parents'] ?? '1') === '1')></label>
                    <label class="toggle-row"><span>Show to Teachers &amp; Staff</span><input type="checkbox" class="erp-switch" name="show_apps_staff" value="1" @checked(($settings['show_apps_staff'] ?? '1') === '1')></label>
                </div>
                <div style="text-align:right"><button type="submit" class="button btn-cyan">Save App Distribution</button></div>
            </form>

        @elseif($section === 'payment-gateways')
            <div class="cmd-head">
                <div><h2>Payment Gateways</h2><p style="color:var(--muted)">Configure Razorpay, Stripe, and online fee collection gateway credentials.</p></div>
                <a href="{{ route('platform.billing') }}" class="button secondary">Open Billing &amp; Invoices →</a>
            </div>
            <form method="post" action="{{ route('platform.settings.save') }}" style="display:grid;gap:14px">
                @csrf
                <input type="hidden" name="_section" value="payment-gateways">
                <input type="hidden" name="_toggles" value="online_payments_enabled">
                <label class="toggle-row"><span><strong>Enable Online Fee Payments</strong></span><input type="checkbox" class="erp-switch" name="online_payments_enabled" value="1" @checked(($settings['online_payments_enabled'] ?? '1') === '1')></label>
                <div class="form-grid" style="grid-template-columns:1fr 1fr">
                    <label>Environment Mode
                        <select name="gateway_mode">
                            <option value="sandbox" @selected(($settings['gateway_mode'] ?? 'sandbox') === 'sandbox')>Test / Sandbox</option>
                            <option value="live" @selected(($settings['gateway_mode'] ?? 'sandbox') === 'live')>Live Production</option>
                        </select>
                    </label>
                    <label>Default Gateway
                        <select name="default_gateway">
                            <option value="razorpay" @selected(($settings['default_gateway'] ?? 'razorpay') === 'razorpay')>Razorpay</option>
                            <option value="stripe" @selected(($settings['default_gateway'] ?? 'razorpay') === 'stripe')>Stripe</option>
                            <option value="upi" @selected(($settings['default_gateway'] ?? 'razorpay') === 'upi')>UPI / QR</option>
                        </select>
                    </label>
                    <label>Razorpay Key ID<input type="text" name="razorpay_key_id" value="{{ $settings['razorpay_key_id'] ?? '' }}" placeholder="rzp_live_..."></label>
                    <label>Razorpay Key Secret<input type="password" name="razorpay_key_secret" value="{{ $settings['razorpay_key_secret'] ?? '' }}" placeholder="••••••••"></label>
                    <label>Stripe Publishable Key<input type="text" name="stripe_public_key" value="{{ $settings['stripe_public_key'] ?? '' }}" placeholder="pk_live_..."></label>
                    <label>Stripe Secret Key<input type="password" name="stripe_secret_key" value="{{ $settings['stripe_secret_key'] ?? '' }}" placeholder="••••••••"></label>
                </div>
                <div style="text-align:right"><button type="submit" class="button btn-cyan">Save Gateway Settings</button></div>
            </form>

        @elseif($section === 'sms-gateways')
            <div class="cmd-head">
                <div><h2>SMS Gateways</h2><p style="color:var(--muted)">Configure SMS providers, sender ID, and DLT registration for OTP &amp; fee reminders.</p></div>
                <a href="{{ route('platform.comms') }}" class="button secondary">Open Comms Wallet →</a>
            </div>
            <form method="post" action="{{ route('platform.settings.save') }}" style="display:grid;gap:14px">
                @csrf
                <input type="hidden" name="_section" value="sms-gateways">
                <input type="hidden" name="_toggles" value="sms_enabled">
                <label class="toggle-row"><span><strong>Enable Platform SMS Alerts</strong></span><input type="checkbox" class="erp-switch" name="sms_enabled" value="1" @checked(($settings['sms_enabled'] ?? '1') === '1')></label>
                <div class="form-grid" style="grid-template-columns:1fr 1fr">
                    <label>SMS Provider
                        <select name="sms_provider">
                            @foreach(['MSG91', 'Twilio', 'Textlocal', 'Fast2SMS', 'Custom HTTP'] as $prov)
                                <option value="{{ $prov }}" @selected(($settings['sms_provider'] ?? 'MSG91') === $prov)>{{ $prov }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Sender ID<input type="text" name="sms_sender_id" value="{{ $settings['sms_sender_id'] ?? 'JSTCMP' }}" maxlength="12"></label>
                    <label>API Key / Auth Token<input type="password" name="sms_api_key" value="{{ $settings['sms_api_key'] ?? '' }}" placeholder="••••••••"></label>
                    <label>DLT Entity ID (India)<input type="text" name="sms_dlt_entity_id" value="{{ $settings['sms_dlt_entity_id'] ?? '' }}" placeholder="1201..."></label>
                </div>
                <div style="text-align:right"><button type="submit" class="button btn-cyan">Save SMS Gateway</button></div>
            </form>

        @elseif($section === 'menu-builder')
            <div class="cmd-head">
                <div><h2>Menu Builder</h2><p style="color:var(--muted)">Control default sidebar section visibility and workspace landing routes.</p></div>
            </div>
            <form method="post" action="{{ route('platform.settings.save') }}" style="display:grid;gap:14px">
                @csrf
                <input type="hidden" name="_section" value="menu-builder">
                <input type="hidden" name="_toggles" value="menu_show_academics,menu_show_operations,menu_show_suite,menu_show_ai,menu_show_import">
                <div class="form-grid" style="grid-template-columns:1fr 1fr">
                    <label>Default Landing Page
                        <select name="menu_default_landing">
                            <option value="dashboard" @selected(($settings['menu_default_landing'] ?? 'dashboard') === 'dashboard')>Dashboard</option>
                            <option value="navigator" @selected(($settings['menu_default_landing'] ?? 'dashboard') === 'navigator')>ERP Navigator</option>
                            <option value="fees" @selected(($settings['menu_default_landing'] ?? 'dashboard') === 'fees')>Finance &amp; Fees Hub</option>
                        </select>
                    </label>
                    <label>Sidebar Brand Subtitle<input type="text" name="sidebar_subtitle" value="{{ $settings['sidebar_subtitle'] ?? 'Smart Campus. Smarter Management.' }}"></label>
                </div>
                <div class="grid-2" style="gap:10px">
                    <label class="toggle-row"><span>Show Academics Menu Group</span><input type="checkbox" class="erp-switch" name="menu_show_academics" value="1" @checked(($settings['menu_show_academics'] ?? '1') === '1')></label>
                    <label class="toggle-row"><span>Show Operations Menu Group</span><input type="checkbox" class="erp-switch" name="menu_show_operations" value="1" @checked(($settings['menu_show_operations'] ?? '1') === '1')></label>
                    <label class="toggle-row"><span>Show School Suite Menu</span><input type="checkbox" class="erp-switch" name="menu_show_suite" value="1" @checked(($settings['menu_show_suite'] ?? '1') === '1')></label>
                    <label class="toggle-row"><span>Show AI Assistant &amp; Import Hub</span><input type="checkbox" class="erp-switch" name="menu_show_ai" value="1" @checked(($settings['menu_show_ai'] ?? '1') === '1')></label>
                </div>
                <div style="text-align:right"><button type="submit" class="button btn-cyan">Save Menu Settings</button></div>
            </form>

        @elseif($section === 'face-vectors')
            <div class="cmd-head">
                <div><h2>Face Vectors &amp; Biometric AI</h2><p style="color:var(--muted)">Configure facial recognition login, attendance matching thresholds, and liveness detection.</p></div>
            </div>
            <form method="post" action="{{ route('platform.settings.save') }}" style="display:grid;gap:14px">
                @csrf
                <input type="hidden" name="_section" value="face-vectors">
                <input type="hidden" name="_toggles" value="face_login_enabled,face_liveness_check">
                <label class="toggle-row"><span><strong>Enable Face Recognition</strong><small style="display:block;color:var(--muted);font-weight:500">Allow face vector verification for staff attendance &amp; login</small></span><input type="checkbox" class="erp-switch" name="face_login_enabled" value="1" @checked(($settings['face_login_enabled'] ?? '0') === '1')></label>
                <label class="toggle-row"><span><strong>Require Liveness Anti-Spoof Check</strong></span><input type="checkbox" class="erp-switch" name="face_liveness_check" value="1" @checked(($settings['face_liveness_check'] ?? '1') === '1')></label>
                <div class="form-grid" style="grid-template-columns:1fr 1fr">
                    <label>Match Confidence Threshold
                        <select name="face_match_threshold">
                            @foreach(['0.75' => '0.75 (Relaxed)', '0.85' => '0.85 (Balanced)', '0.90' => '0.90 (Strict)', '0.95' => '0.95 (High Security)'] as $val => $lbl)
                                <option value="{{ $val }}" @selected(($settings['face_match_threshold'] ?? '0.85') === $val)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Max Enrolled Vectors per User<input type="number" min="1" max="10" name="face_max_vectors" value="{{ $settings['face_max_vectors'] ?? '3' }}"></label>
                </div>
                <div style="text-align:right"><button type="submit" class="button btn-cyan">Save Face Vector Settings</button></div>
            </form>

        @else
            <div class="cmd-head"><div><h2>{{ ucwords(str_replace('-', ' ', $section)) }}</h2><p style="color:var(--muted)">Configure {{ str_replace('-', ' ', $section) }} preferences for the platform.</p></div></div>
            @if($section === 'roles')
                <div style="display:grid;gap:16px">
                    <section class="card" style="border:1.5px solid #bae6fd;background:#f8fbff">
                        <header class="card-header" style="min-height:54px">
                            <div>
                                <h3 style="margin:0;font-size:15px">Create Custom Role</h3>
                                <p style="font-size:12px">Define a new role and pick the exact modules &amp; permissions it can access.</p>
                            </div>
                        </header>
                        <form method="post" action="{{ route('platform.settings.roles.create') }}" class="card-body">
                            @csrf
                            <div class="form-grid" style="grid-template-columns:1fr 180px 1.4fr;gap:12px;margin-bottom:12px">
                                <label>Role Name *<input type="text" name="name" required placeholder="e.g. Librarian, Exam Coordinator"></label>
                                <label>Scope
                                    <select name="scope">
                                        <option value="school">School</option>
                                        <option value="platform">Platform</option>
                                    </select>
                                </label>
                                <label>Description<input type="text" name="description" placeholder="Short summary of what this role manages"></label>
                            </div>
                            <details style="margin-bottom:12px">
                                <summary style="cursor:pointer;font-size:12px;font-weight:700;color:#0284c7">Select Initial Permissions (optional — can also be edited below)</summary>
                                <div class="grid-3" style="gap:12px;margin-top:10px">
                                    @foreach($permissions as $groupName => $groupPerms)
                                        <div style="border:1px solid var(--line);border-radius:8px;padding:10px;background:#fff">
                                            <strong style="display:block;font-size:11px;text-transform:uppercase;color:var(--muted);margin-bottom:8px">{{ $groupName }}</strong>
                                            <div style="display:grid;gap:6px">
                                                @foreach($groupPerms as $perm)
                                                    <label style="display:flex;align-items:center;gap:7px;font-size:12px;font-weight:550;cursor:pointer">
                                                        <input type="checkbox" name="permissions[]" value="{{ $perm->id }}">
                                                        <span>{{ $perm->name }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </details>
                            <div style="text-align:right">
                                <button type="submit" class="button primary"><x-erp-icon name="plus"/> Create Role</button>
                            </div>
                        </form>
                    </section>

                    @php $coreSlugs = ['super-admin', 'school-admin', 'branch-admin', 'teacher', 'accountant', 'student-parent']; @endphp
                    @foreach($roles as $r)
                        @php $assigned = $rolePermMap[$r->id] ?? []; @endphp
                        <section class="card">
                            <header class="card-header" style="min-height:54px">
                                <div>
                                    <h3 style="margin:0;font-size:15px">{{ $r->name }} <span class="badge {{ $r->scope === 'platform' ? 'violet' : 'cyan' }}" style="margin-left:6px">{{ ucfirst($r->scope) }}</span></h3>
                                    <p style="font-size:12px">{{ $r->description }}</p>
                                </div>
                                <div class="row-actions">
                                    <span class="badge gray">{{ count($assigned) }} permissions</span>
                                    @if($r->slug === 'super-admin')
                                        <span class="badge amber">READ-ONLY</span>
                                    @elseif(!$r->is_system && !in_array($r->slug, $coreSlugs, true))
                                        <form method="post" action="{{ route('platform.settings.roles.delete', $r->id) }}" class="row-actions" style="gap:6px" onsubmit="return confirm('Delete custom role {{ $r->name }}?')">
                                            @csrf @method('DELETE')
                                            <select name="reassign_role_id" style="min-height:28px;font-size:11.5px;padding:2px 6px;width:auto" title="Reassign users if in use">
                                                <option value="">Reassign if in use...</option>
                                                @foreach($roles->where('id', '!=', $r->id) as $rep)
                                                    <option value="{{ $rep->id }}">{{ $rep->name }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="danger-link" style="background:none;border:0;font-size:12px">Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </header>
                            <form method="post" action="{{ route('platform.settings.roles.save') }}" class="card-body" id="role-form-{{ $r->id }}">
                                @csrf
                                <input type="hidden" name="role_id" value="{{ $r->id }}">
                                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;flex-wrap:wrap;gap:8px">
                                    <small style="color:var(--muted)">
                                        @if($r->slug === 'super-admin')
                                            Owner (Super Admin) permissions are locked and read-only.
                                        @else
                                            Tick the modules and actions this role is allowed to access.
                                        @endif
                                    </small>
                                    @if($r->slug !== 'super-admin')
                                    <div class="row-actions">
                                        <button type="button" class="button secondary" style="min-height:28px;padding:3px 10px;font-size:11.5px" onclick="document.querySelectorAll('#role-form-{{ $r->id }} input[type=checkbox]').forEach(c => c.checked = true)">Select All</button>
                                        <button type="button" class="button secondary" style="min-height:28px;padding:3px 10px;font-size:11.5px" onclick="document.querySelectorAll('#role-form-{{ $r->id }} input[type=checkbox]').forEach(c => c.checked = false)">Clear All</button>
                                    </div>
                                    @endif
                                </div>
                                <div class="grid-3" style="gap:12px;margin-bottom:12px">
                                    @foreach($permissions as $groupName => $groupPerms)
                                        <div style="border:1px solid var(--line);border-radius:8px;padding:10px">
                                            <strong style="display:block;font-size:11px;text-transform:uppercase;color:var(--muted);margin-bottom:8px">{{ $groupName }}</strong>
                                            <div style="display:grid;gap:6px">
                                                @foreach($groupPerms as $perm)
                                                    <label style="display:flex;align-items:center;gap:7px;font-size:12px;font-weight:550;cursor:pointer">
                                                        <input type="checkbox" name="permissions[]" value="{{ $perm->id }}" @checked(in_array($perm->id, $assigned)) @disabled($r->slug === 'super-admin')>
                                                        <span>{{ $perm->name }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                @if($r->slug !== 'super-admin')
                                <div style="text-align:right">
                                    <button type="submit" class="button btn-cyan">Save {{ $r->name }} Permissions</button>
                                </div>
                                @endif
                            </form>
                        </section>
                    @endforeach
                </div>
            @else
                <form method="post" action="{{ route('platform.settings.save') }}" class="card card-body">
                    @csrf
                    <input type="hidden" name="_section" value="{{ $section }}">
                    <div class="form-grid" style="grid-template-columns:1fr">
                        <label>Configuration Note / JSON<textarea name="section_{{ $section }}_config" rows="4">{{ $settings['section_'.$section.'_config'] ?? '' }}</textarea></label>
                    </div>
                    <div style="text-align:right"><button type="submit" class="button btn-cyan">Save Changes</button></div>
                </form>
            @endif
        @endif
    </div>
</div>
@endsection
