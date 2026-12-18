@extends('erp.layout')
@section('title', 'Platform Settings')
@section('content')
@php
    $tabs = [
        'general-branding' => ['General & Branding', 'edit', 'Configure platform identity, footer text, default country and currency.'],
        'app-branding' => ['App Branding', 'shield', 'Set shared mobile app identity, quick themes, and per-app overrides for Parent, Staff, and Driver apps.'],
        'payments' => ['Payments', 'wallet', 'Default Currency sets the currency for all subscription plans. Payment Mode: Sandbox is for testing, Live is for real payments.'],
        'subscriptions' => ['Subscriptions', 'calendar', 'Renewals: Configure reminder intervals and grace periods for school subscriptions. Multi-channel adds SMS/WhatsApp on top of email.'],
        'dashboard-themes' => ['Dashboard Themes', 'grid', 'Themes: Control which dashboard styles schools can choose. The default theme is auto-applied to newly created schools.'],
        'login-designs' => ['Login Page Designs', 'lock', 'Login Designs: Sets the design of the central login page on your main domain. Schools on custom domains keep their own design.'],
        'registration-security' => ['Registration & Security', 'key', 'Enable OTP Options: Master switches for email/WhatsApp OTP verification, math captcha, 2FA, and biometric face login.'],
        'whatsapp-gateway' => ['WhatsApp Gateway', 'mail', 'Platform Gateway: Used for registration notifications and system alerts when a school hasn\'t configured their own gateway.'],
        'mail-smtp' => ['Mail (SMTP)', 'mail', 'SMTP: Provide your SMTP credentials here to ensure the system can send emails for registrations, notifications, and OTPs.'],
        'push-notifications' => ['Push Notifications', 'bell', 'Step 1: Go to Firebase Console -> Project Settings -> Service Accounts. Step 2: Copy client config & enable FCM per school.'],
        'telegram-bot' => ['Telegram Bot', 'activity', 'Step 1: Message @BotFather (/newbot). Step 2: Copy Bot Token. Step 3: Get Chat ID from @userinfobot for real-time alerts.'],
        'comms-meta' => ['Comms Wallet (Meta/DLT)', 'database', 'Platform-owned Meta Cloud API (WhatsApp) and India DLT (SMS) credentials used for prepaid Communication Wallet messages.'],
    ];
    $allowedThemes = json_decode($settings['allowed_dashboard_themes'] ?? '[]', true) ?: ['Classic Dashboard', 'Action V2 (Clean)', 'Command Center (Warm ERP)'];
@endphp

<div class="page-heading">
    <div><h1>Platform Settings</h1></div>
    <div class="heading-actions">
        <a href="{{ route('platform.settings') }}" class="button secondary">Open Settings Command Center</a>
    </div>
</div>

<div style="display:grid;grid-template-columns:250px minmax(0,1fr);gap:16px;align-items:start">
    <div style="display:grid;gap:14px">
        <section class="card" style="padding:8px">
            @foreach($tabs as $tKey => [$tLabel, $tIcon])
                <a href="{{ route('platform.settings.general', ['tab' => $tKey]) }}"
                   class="cmd-nav-item {{ $tab === $tKey ? 'active' : '' }}"
                   style="{{ $tab === $tKey ? 'background:#0284c7;color:#fff' : '' }}">
                    <span><x-erp-icon :name="$tIcon" style="width:14px;height:14px;margin-right:6px"/> {{ $tLabel }}</span>
                </a>
            @endforeach
        </section>

        <section class="card">
            <header class="card-header" style="min-height:48px;padding:10px 14px">
                <div><h2 style="font-size:14px;color:#0284c7"><x-erp-icon name="book" style="width:15px;height:15px"/> Quick Guide</h2></div>
            </header>
            <div class="card-body" style="font-size:12px;color:var(--muted);line-height:1.6">
                {{ $tabs[$tab][2] ?? $tabs['general-branding'][2] }}
            </div>
        </section>
    </div>

    <div class="card card-body">
        @if($tab === 'general-branding')
            <div class="badge green" style="margin-bottom:14px;display:block;padding:8px 12px">GENERAL &amp; BRANDING</div>
            <form method="post" action="{{ route('platform.settings.save') }}">
                @csrf
                <input type="hidden" name="_section" value="general-branding">
                <div class="form-grid" style="grid-template-columns:1fr 1fr">
                    <label>Platform Name<input type="text" name="platform_name" value="{{ $settings['platform_name'] ?? 'Multi School ERP v3.8' }}"></label>
                    <label>Footer Text<input type="text" name="footer_text" value="{{ $settings['footer_text'] ?? 'Projectworlds Multi School ERP v3.8' }}"></label>
                    <label>Country<input type="text" name="country" value="{{ $settings['country'] ?? 'IN' }}"></label>
                    <label>Currency Symbol<input type="text" name="currency_symbol" value="{{ $settings['currency_symbol'] ?? '₹' }}"></label>
                </div>
                <div style="text-align:right"><button type="submit" class="button btn-cyan">Save General Settings</button></div>
            </form>

        @elseif($tab === 'app-branding')
            <div class="badge green" style="margin-bottom:12px;display:block;padding:8px 12px">MOBILE APP BRANDING (WHITE-LABEL)</div>
            <form method="post" action="{{ route('platform.settings.save') }}">
                @csrf
                <input type="hidden" name="_section" value="app-branding">
                <input type="hidden" name="_toggles" value="dynamic_app_branding">
                <label class="toggle-row" style="margin-bottom:14px"><span><strong>Enable dynamic branding in the apps</strong> — when OFF, apps use their built-in default theme.</span><input type="checkbox" name="dynamic_app_branding" value="1" @checked(($settings['dynamic_app_branding'] ?? '1') === '1')></label>
                <strong style="display:block;font-size:12px;margin-bottom:6px">Quick Themes</strong>
                <div class="swatch-row" style="margin-bottom:14px">
                    @foreach([
                        ['Heritage', '#7f1d1d', '#b91c1c', '#ca8a04', '#ef4444'],
                        ['Orange', '#ea580c', '#f97316', '#eab308', '#dc2626'],
                        ['Ocean', '#0284c7', '#0369a1', '#06b6d4', '#f59e0b'],
                        ['Emerald', '#059669', '#047857', '#10b981', '#f59e0b'],
                        ['Teal', '#0d9488', '#0f766e', '#14b8a6', '#f97316'],
                        ['Royal', '#4f46e5', '#4338ca', '#818cf8', '#ec4899'],
                        ['Crimson', '#991b1b', '#dc2626', '#f59e0b', '#fb7185'],
                        ['Sunset', '#c2410c', '#ea580c', '#facc15', '#e11d48'],
                        ['Indigo', '#3730a3', '#4f46e5', '#06b6d4', '#f43f5e'],
                    ] as [$tName, $p, $s, $t, $a])
                        <button type="button" class="badge" style="background:{{ $p }};color:#fff;border:0;padding:6px 10px"
                                onclick="document.querySelector('[name=brand_primary]').value='{{ $p }}';document.querySelector('[name=brand_secondary]').value='{{ $s }}';document.querySelector('[name=brand_tertiary]').value='{{ $t }}';document.querySelector('[name=brand_accent]').value='{{ $a }}'">{{ $tName }}</button>
                    @endforeach
                </div>
                <div class="form-grid" style="grid-template-columns:1fr">
                    <label>App Display Name<input type="text" name="mobile_app_name" value="{{ $settings['mobile_app_name'] ?? 'Multi School ERP v3.8' }}"></label>
                </div>
                <div class="form-grid" style="grid-template-columns:repeat(4,1fr)">
                    <label>Primary Color<input type="color" name="brand_primary" value="{{ $settings['brand_primary'] ?? '#7f1d1d' }}" style="height:38px"></label>
                    <label>Secondary Color<input type="color" name="brand_secondary" value="{{ $settings['brand_secondary'] ?? '#b91c1c' }}" style="height:38px"></label>
                    <label>Tertiary Color<input type="color" name="brand_tertiary" value="{{ $settings['brand_tertiary'] ?? '#ca8a04' }}" style="height:38px"></label>
                    <label>Accent Color<input type="color" name="brand_accent" value="{{ $settings['brand_accent'] ?? '#ef4444' }}" style="height:38px"></label>
                </div>
                <div class="grid-sidebar" style="margin-top:14px;align-items:center">
                    <div class="card card-body">
                        <strong>Per-app overrides</strong>
                        <p style="font-size:12px;color:var(--muted);margin-top:4px">Parent &amp; Student App, Staff App, and Driver App inherit these shared defaults unless customized per school.</p>
                    </div>
                    <div style="border:3px solid #475569;border-radius:16px;padding:12px;width:190px;margin:0 auto;background:#fff">
                        <div style="background:{{ $settings['brand_primary'] ?? '#7f1d1d' }};color:#fff;padding:8px;border-radius:8px;font-size:11px;font-weight:700;margin-bottom:8px">{{ $settings['mobile_app_name'] ?? 'Multi School ERP' }}</div>
                        <div style="font-size:10px;color:var(--muted);margin-bottom:8px">Attendance · Present today</div>
                        <div style="background:{{ $settings['brand_secondary'] ?? '#b91c1c' }};color:#fff;text-align:center;padding:6px;border-radius:6px;font-size:10px;font-weight:700">Pay Fees</div>
                    </div>
                </div>
                <div style="text-align:right;margin-top:14px"><button type="submit" class="button btn-cyan">Save App Branding</button></div>
            </form>

        @elseif($tab === 'payments')
            <div class="badge green" style="margin-bottom:14px;display:block;padding:8px 12px">SUBSCRIPTION PAYMENT SETTINGS</div>
            <form method="post" action="{{ route('platform.settings.save') }}">
                @csrf
                <input type="hidden" name="_section" value="payments">
                <div class="form-grid" style="grid-template-columns:1fr">
                    <label>Default Currency for Subscriptions<select name="default_currency"><option @selected(($settings['default_currency'] ?? '')==='Indian Rupee (₹)')>Indian Rupee (₹)</option><option @selected(($settings['default_currency'] ?? '')==='US Dollar ($)')>US Dollar ($)</option></select></label>
                    <label>Platform Payment Mode<select name="payment_mode"><option @selected(($settings['payment_mode'] ?? '')==='Live (Accept Real Payments)')>Live (Accept Real Payments)</option><option @selected(($settings['payment_mode'] ?? '')==='Sandbox (Test Mode)')>Sandbox (Test Mode)</option></select></label>
                </div>
                <div style="text-align:right"><button type="submit" class="button btn-cyan">Save Payments</button></div>
            </form>

        @elseif($tab === 'subscriptions')
            <div class="badge green" style="margin-bottom:14px;display:block;padding:8px 12px">SUBSCRIPTION &amp; RENEWAL MANAGEMENT</div>
            <form method="post" action="{{ route('platform.settings.save') }}">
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

        @elseif($tab === 'dashboard-themes')
            <div class="badge amber" style="margin-bottom:14px;display:block;padding:8px 12px">DASHBOARD THEME SETTINGS</div>
            <form method="post" action="{{ route('platform.settings.save') }}">
                @csrf
                <input type="hidden" name="_section" value="dashboard-themes">
                <div class="grid-4">
                    @foreach(['Classic Dashboard (Legacy)', 'Action V2 (Clean)', 'Action V2 (Colorful)', 'Action V3 (Smart)', 'Mac OS Style', 'Futuristic Command Center', 'Analytics Pro', 'Executive Pro', 'Command Center (Warm ERP)'] as $th)
                        <label class="card card-body" style="text-align:center;cursor:pointer">
                            <div style="height:48px;background:#f1f5f9;border-radius:6px;margin-bottom:8px;display:grid;place-items:center;font-size:10px;color:var(--muted)">Theme</div>
                            <strong style="display:block;font-size:11px;margin-bottom:6px">{{ $th }}</strong>
                            <input type="checkbox" name="allowed_dashboard_themes[]" value="{{ $th }}" @checked(in_array($th, $allowedThemes))> Allowed
                        </label>
                    @endforeach
                </div>
                <div class="form-grid" style="grid-template-columns:1fr">
                    <label>Default Theme for New Schools
                        <select name="default_dashboard_theme">
                            @foreach(['Command Center (Warm ERP)', 'Classic Dashboard (Legacy)', 'Action V2 (Clean)', 'Analytics Pro'] as $dt)
                                <option @selected(($settings['default_dashboard_theme'] ?? '') === $dt)>{{ $dt }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <div style="text-align:right"><button type="submit" class="button btn-cyan">Save Dashboard Settings</button></div>
            </form>

        @elseif($tab === 'login-designs')
            <div class="badge amber" style="margin-bottom:14px;display:block;padding:8px 12px">CENTRAL LOGIN PAGE DESIGN</div>
            <form method="post" action="{{ route('platform.settings.save') }}">
                @csrf
                <input type="hidden" name="_section" value="login-designs">
                <div class="grid-3">
                    @foreach([
                        ['classic', 'System Default (Classic)', 'Playful orange marketing page with role tiles.', '#f8fafc'],
                        ['campus', 'Campus Pro (Institutional)', 'Clean university-grade split screen.', '#1e293b'],
                        ['modern-split', 'Modern Split (Premium)', 'Bold blue brand panel on the left.', '#1d4ed8'],
                        ['glass', 'Centered Glassmorphism', 'Dark slate backdrop with frosted card.', '#0f172a'],
                        ['aurora', 'Aurora Night (Immersive)', 'Animated aurora gradients over deep night sky.', '#020617'],
                        ['minimal', 'Minimal Luxe (Elegant)', 'Ivory whitespace and serif headline.', '#fefce8'],
                        ['custom', 'Custom Design (Your Own)', 'Build your own login page layout & colors.', '#6366f1'],
                    ] as [$lKey, $lName, $lDesc, $lBg])
                        <label class="template-card {{ ($settings['login_page_design'] ?? 'classic') === $lKey ? 'selected' : '' }}">
                            <div style="height:46px;background:{{ $lBg }};border-radius:6px;margin-bottom:8px"></div>
                            <input type="radio" name="login_page_design" value="{{ $lKey }}" @checked(($settings['login_page_design'] ?? 'classic') === $lKey)>
                            <strong style="font-size:12px">{{ $lName }}</strong>
                            <small style="display:block;color:var(--muted);margin-top:4px">{{ $lDesc }}</small>
                        </label>
                    @endforeach
                </div>
                <div style="text-align:right"><button type="submit" class="button btn-cyan">Save Login Design</button></div>
            </form>

        @elseif($tab === 'registration-security')
            <div class="badge rose" style="margin-bottom:14px;display:block;padding:8px 12px">REGISTRATION &amp; ONBOARDING</div>
            <form method="post" action="{{ route('platform.settings.save') }}">
                @csrf
                <input type="hidden" name="_section" value="registration-security">
                <input type="hidden" name="_toggles" value="enable_email_verification,enable_wa_otp,enable_math_captcha,require_2fa_otp,enable_passwordless_otp,enable_face_login,notify_sms_admin,notify_wa_admin">
                <div class="grid-2">
                    <div style="display:grid;gap:10px">
                        <label class="toggle-row"><span><strong>Enable Email Verification</strong><small style="display:block;color:var(--muted)">Send verification link after registration.</small></span><input type="checkbox" name="enable_email_verification" value="1" @checked(($settings['enable_email_verification'] ?? '0') === '1')></label>
                        <label class="toggle-row"><span><strong>Enable WhatsApp OTP Verification</strong><small style="display:block;color:var(--muted)">Send 6-digit OTP via WhatsApp.</small></span><input type="checkbox" name="enable_wa_otp" value="1" @checked(($settings['enable_wa_otp'] ?? '0') === '1')></label>
                        <label class="toggle-row"><span><strong>Send SMS to School Admin</strong></span><input type="checkbox" name="notify_sms_admin" value="1" @checked(($settings['notify_sms_admin'] ?? '0') === '1')></label>
                    </div>
                    <div style="display:grid;gap:10px">
                        <label class="toggle-row"><span><strong>Enable Math Captcha</strong></span><input type="checkbox" name="enable_math_captcha" value="1" @checked(($settings['enable_math_captcha'] ?? '1') === '1')></label>
                        <label class="toggle-row"><span><strong>Require an OTP after the password</strong></span><input type="checkbox" name="require_2fa_otp" value="1" @checked(($settings['require_2fa_otp'] ?? '0') === '1')></label>
                        <label class="toggle-row"><span><strong>Show "Sign in with OTP"</strong></span><input type="checkbox" name="enable_passwordless_otp" value="1" @checked(($settings['enable_passwordless_otp'] ?? '0') === '1')></label>
                        <label class="toggle-row"><span><strong>Enable Face Login (Biometric)</strong></span><input type="checkbox" name="enable_face_login" value="1" @checked(($settings['enable_face_login'] ?? '1') === '1')></label>
                    </div>
                </div>
                <div style="text-align:right"><button type="submit" class="button btn-cyan">Save Registration Settings</button></div>
            </form>

        @elseif($tab === 'whatsapp-gateway')
            <div class="badge green" style="margin-bottom:14px;display:block;padding:8px 12px">PLATFORM WHATSAPP GATEWAY</div>
            <form method="post" action="{{ route('platform.settings.save') }}">
                @csrf
                <input type="hidden" name="_section" value="whatsapp-gateway">
                <div class="form-grid" style="grid-template-columns:1fr 1fr">
                    <label style="grid-column:1/-1">WhatsApp API URL<input type="url" name="wa_api_url" value="{{ $settings['wa_api_url'] ?? 'https://sendwapi.com/send-message' }}"></label>
                    <label>API Key<input type="text" name="wa_api_key" value="{{ $settings['wa_api_key'] ?? '' }}"></label>
                    <label>Sender Number<input type="text" name="wa_sender" value="{{ $settings['wa_sender'] ?? '' }}"></label>
                </div>
                <div style="text-align:right"><button type="submit" class="button btn-cyan">Save WhatsApp Settings</button></div>
            </form>

        @elseif($tab === 'mail-smtp')
            <div class="badge cyan" style="margin-bottom:14px;display:block;padding:8px 12px">MAIL (SMTP) SETTINGS</div>
            <form method="post" action="{{ route('platform.settings.save') }}">
                @csrf
                <input type="hidden" name="_section" value="mail-smtp">
                <input type="hidden" name="_toggles" value="smtp_active">
                <label class="toggle-row" style="margin-bottom:14px"><span><strong>Use These Settings (Active)</strong></span><input type="checkbox" name="smtp_active" value="1" @checked(($settings['smtp_active'] ?? '1') === '1')></label>
                <div class="form-grid" style="grid-template-columns:1fr 1fr">
                    <label>Mail Host<input type="text" name="mail_host" value="{{ $settings['mail_host'] ?? 'mail.projectworlds.com' }}"></label>
                    <label>Mail Port<input type="text" name="mail_port" value="{{ $settings['mail_port'] ?? '465' }}"></label>
                    <label>Mail Username<input type="text" name="mail_username" value="{{ $settings['mail_username'] ?? 'noreply@projectworlds.com' }}"></label>
                    <label>Mail Password<input type="password" name="mail_password" value="{{ $settings['mail_password'] ?? '' }}" placeholder="••••••••"></label>
                    <label>Mail Encryption<input type="text" name="mail_encryption" value="{{ $settings['mail_encryption'] ?? 'ssl' }}"></label>
                    <label>Mail From Address<input type="email" name="mail_from_address" value="{{ $settings['mail_from_address'] ?? 'noreply@projectworlds.com' }}"></label>
                    <label style="grid-column:1/-1">Mail From Name<input type="text" name="mail_from_name" value="{{ $settings['mail_from_name'] ?? 'Multi School ERP' }}"></label>
                </div>
                <div style="text-align:right"><button type="submit" class="button btn-cyan">Save Mail Settings</button></div>
            </form>

        @elseif($tab === 'push-notifications')
            <div class="badge rose" style="margin-bottom:14px;display:block;padding:8px 12px">FIREBASE CLOUD MESSAGING (PUSH NOTIFICATIONS)</div>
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

        @elseif($tab === 'telegram-bot')
            <div class="badge cyan" style="margin-bottom:14px;display:block;padding:8px 12px">TELEGRAM BOT MONITORING</div>
            <form method="post" action="{{ route('platform.settings.save') }}">
                @csrf
                <input type="hidden" name="_section" value="telegram-bot">
                <input type="hidden" name="_toggles" value="tg_enabled,tg_health,tg_errors,tg_security">
                <label class="toggle-row" style="margin-bottom:14px"><span><strong>Enable Telegram Monitoring</strong></span><input type="checkbox" name="tg_enabled" value="1" @checked(($settings['tg_enabled'] ?? '1') === '1')></label>
                <div class="form-grid" style="grid-template-columns:2fr 1fr">
                    <label>Bot Token<input type="text" name="tg_bot_token" value="{{ $settings['tg_bot_token'] ?? '' }}"></label>
                    <label>Chat ID<input type="text" name="tg_chat_id" value="{{ $settings['tg_chat_id'] ?? '' }}"></label>
                </div>
                <div class="grid-3" style="margin-bottom:14px">
                    <label class="toggle-row"><span>Health &amp; system</span><input type="checkbox" name="tg_health" value="1" @checked(($settings['tg_health'] ?? '1') === '1')></label>
                    <label class="toggle-row"><span>Error digest</span><input type="checkbox" name="tg_errors" value="1" @checked(($settings['tg_errors'] ?? '1') === '1')></label>
                    <label class="toggle-row"><span>Security</span><input type="checkbox" name="tg_security" value="1" @checked(($settings['tg_security'] ?? '1') === '1')></label>
                </div>
                <div style="text-align:right"><button type="submit" class="button btn-cyan">Save Telegram Settings</button></div>
            </form>

        @elseif($tab === 'comms-meta')
            <div class="badge blue" style="margin-bottom:14px;display:block;padding:8px 12px">PLATFORM META / DLT CONFIGURATION</div>
            <form method="post" action="{{ route('platform.settings.save') }}">
                @csrf
                <input type="hidden" name="_section" value="comms-meta">
                <div class="form-grid" style="grid-template-columns:1fr 1fr">
                    <label style="grid-column:1/-1">WhatsApp Sending Provider<select name="meta_provider"><option>Meta Cloud API (Official)</option><option>Twilio WhatsApp</option></select></label>
                    <label>Phone Number ID<input type="text" name="meta_phone_id" value="{{ $settings['meta_phone_id'] ?? '' }}"></label>
                    <label>WABA ID<input type="text" name="meta_waba_id" value="{{ $settings['meta_waba_id'] ?? '' }}"></label>
                    <label>Access Token<input type="password" name="meta_access_token" value="{{ $settings['meta_access_token'] ?? '' }}"></label>
                    <label>API Version<input type="text" name="meta_api_version" value="{{ $settings['meta_api_version'] ?? 'v21.0' }}"></label>
                    <label>DLT Sender / Header ID<input type="text" name="dlt_sender_id" value="{{ $settings['dlt_sender_id'] ?? '' }}" placeholder="e.g. SCHOOL"></label>
                    <label>DLT Principal Entity (PE) ID<input type="text" name="dlt_pe_id" value="{{ $settings['dlt_pe_id'] ?? '' }}"></label>
                </div>
                <div style="text-align:right"><button type="submit" class="button btn-cyan">Save Comms Config</button></div>
            </form>
        @endif
    </div>
</div>
@endsection
