@extends('erp.layout')
@section('title', 'Create administrator')
@section('content')
<main class="auth-shell">
    <div class="auth-bg-dots" aria-hidden="true"></div>

    <svg class="auth-campus-art" viewBox="0 0 420 120" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <rect x="0" y="102" width="420" height="18" fill="#d9eaf7"/>
        <rect x="172" y="102" width="76" height="18" fill="#cbd5e1"/>
        <rect x="68" y="48" width="284" height="54" rx="4" fill="#e2edf7"/>
        <rect x="150" y="28" width="120" height="74" rx="4" fill="#cfe2f3"/>
        <polygon points="142,30 210,8 278,30" fill="#93c5fd"/>
        <circle cx="210" cy="48" r="10" fill="#fff" stroke="#60a5fa" stroke-width="2"/>
        <path d="M210 43v5l3 2" stroke="#0284c7" stroke-width="1.8" stroke-linecap="round"/>
        <rect x="194" y="72" width="32" height="30" rx="14" fill="#0c2340"/>
        <rect x="164" y="64" width="16" height="18" rx="2" fill="#fff"/>
        <rect x="240" y="64" width="16" height="18" rx="2" fill="#fff"/>
        <rect x="86" y="62" width="18" height="18" rx="2" fill="#fff"/>
        <rect x="114" y="62" width="18" height="18" rx="2" fill="#fff"/>
        <rect x="288" y="62" width="18" height="18" rx="2" fill="#fff"/>
        <rect x="316" y="62" width="18" height="18" rx="2" fill="#fff"/>
        <circle cx="38" cy="82" r="14" fill="#86efac"/>
        <rect x="36" y="90" width="4" height="12" fill="#64748b"/>
        <circle cx="382" cy="80" r="16" fill="#86efac"/>
        <rect x="380" y="90" width="4" height="12" fill="#64748b"/>
    </svg>

    <section class="auth-left">
        <div class="auth-logo-wrap">
            <img src="{{ asset('erp/just-ecampus-logo.jpg') }}" alt="JUST eCAMPUS — School Management Software" class="auth-logo-img">
        </div>
        <h1 class="auth-hero-title">
            Get Started,
            <span class="accent">Launch Your</span>
            <span class="accent">Smart Campus!</span>
        </h1>
        <p class="auth-hero-sub">
            Create the primary administrator account for your JUST eCAMPUS workspace to configure schools, staff, and academics.
        </p>
    </section>

    <section class="auth-right">
        <div class="auth-card">
            <div class="auth-shield-badge" aria-hidden="true">
                <x-erp-icon name="shield"/>
            </div>

            <div class="auth-card-head">
                <h2>Create Administrator</h2>
                <p>Set up your primary JUST eCAMPUS account</p>
            </div>

            @if($errors->any())
                <div class="auth-alert error" role="alert">{{ $errors->first() }}</div>
            @endif

            <form action="{{ route('setup') }}" method="post">
                @csrf
                <div class="auth-field">
                    <label class="auth-field-label" for="setup-name">Full Name</label>
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon"><x-erp-icon name="user" style="width:16px;height:16px"/></span>
                        <input id="setup-name" name="name" value="{{ old('name') }}" required maxlength="255" autofocus autocomplete="name" placeholder="Enter administrator name">
                    </div>
                </div>

                <div class="auth-field">
                    <label class="auth-field-label" for="setup-email">Email Address</label>
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon"><x-erp-icon name="mail" style="width:16px;height:16px"/></span>
                        <input id="setup-email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="username" placeholder="admin@yourschool.edu">
                    </div>
                </div>

                <div class="auth-field">
                    <div class="auth-field-head">
                        <label class="auth-field-label" for="setup-password">Password</label>
                        <span class="auth-field-note">Min 12 characters</span>
                    </div>
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon"><x-erp-icon name="lock" style="width:16px;height:16px"/></span>
                        <input id="setup-password" name="password" type="password" required minlength="12" maxlength="72" autocomplete="new-password" placeholder="Create a strong password">
                        <button type="button" class="auth-eye-btn" data-toggle-password aria-label="Show password" aria-pressed="false">
                            <x-erp-icon name="eye" style="width:16px;height:16px"/>
                        </button>
                    </div>
                </div>

                <div class="auth-field">
                    <label class="auth-field-label" for="setup-password-confirm">Confirm Password</label>
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon"><x-erp-icon name="lock" style="width:16px;height:16px"/></span>
                        <input id="setup-password-confirm" name="password_confirmation" type="password" required minlength="12" maxlength="72" autocomplete="new-password" placeholder="Re-enter your password">
                        <button type="button" class="auth-eye-btn" data-toggle-password aria-label="Show password" aria-pressed="false">
                            <x-erp-icon name="eye" style="width:16px;height:16px"/>
                        </button>
                    </div>
                </div>

                <button type="submit" class="auth-cta-btn" style="margin-top:6px">
                    <span class="auth-cta-label">Create Administrator Account</span>
                    <span class="auth-cta-arrow" aria-hidden="true"><x-erp-icon name="arrow" style="width:16px;height:16px"/></span>
                </button>
            </form>

            <p class="auth-footer-link">
                Already have an account? <a href="{{ route('login') }}">Sign in to dashboard →</a>
            </p>
        </div>
    </section>
</main>
@endsection
