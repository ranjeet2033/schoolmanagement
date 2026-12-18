@extends('erp.layout')
@section('title', 'Sign in')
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
            Welcome Back,
            <span class="accent">Let's Continue</span>
            <span class="accent">Excellence!</span>
        </h1>
        <p class="auth-hero-sub">
            Manage your institute securely and efficiently with JUST eCAMPUS School Management Software.
        </p>
    </section>

    <section class="auth-right">
        <div class="auth-card">
            <div class="auth-shield-badge" aria-hidden="true">
                <x-erp-icon name="shield"/>
            </div>

            <div class="auth-card-head">
                <h2>Welcome Back 👋</h2>
                <p>Sign in to access your dashboard</p>
            </div>

            @if($errors->any())
                <div class="auth-alert error" role="alert">{{ $errors->first() }}</div>
            @endif

            <form action="{{ route('login') }}" method="post">
                @csrf
                <div class="auth-field">
                    <label class="auth-field-label" for="login-email">Email Address</label>
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon"><x-erp-icon name="mail" style="width:16px;height:16px"/></span>
                        <input id="login-email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="Enter your email">
                    </div>
                </div>

                <div class="auth-field">
                    <div class="auth-field-head">
                        <label class="auth-field-label" for="login-password">Password</label>
                        <span class="auth-field-note">Encrypted Session</span>
                    </div>
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon"><x-erp-icon name="lock" style="width:16px;height:16px"/></span>
                        <input id="login-password" name="password" type="password" required autocomplete="current-password" placeholder="Enter your password">
                        <button type="button" class="auth-eye-btn" data-toggle-password aria-label="Show password" aria-pressed="false">
                            <x-erp-icon name="eye" style="width:16px;height:16px"/>
                        </button>
                    </div>
                </div>

                <label class="auth-remember">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    <span>Keep me signed in</span>
                </label>

                <button type="submit" class="auth-cta-btn">
                    <span class="auth-cta-label">Sign In to Dashboard</span>
                    <span class="auth-cta-arrow" aria-hidden="true"><x-erp-icon name="arrow" style="width:16px;height:16px"/></span>
                </button>
            </form>

            @if(app()->environment('local') && \App\Models\User::exists())
                <div class="auth-divider"><span>OR</span></div>

                <div class="auth-demo-head">
                    <strong>Quick Demo Login</strong>
                    <small>Pick a role. No signup, opens with its exact permissions.</small>
                </div>

                <div class="auth-demo-grid">
                    <form method="post" action="{{ route('quick-login') }}">@csrf
                        <input type="hidden" name="role" value="Super Admin">
                        <button type="submit" class="auth-demo-card">
                            <span class="auth-demo-title"><x-erp-icon name="shield"/> Platform Owner</span>
                            <small class="auth-demo-desc">All schools, billing, servers</small>
                            <span class="auth-demo-link">Open panel →</span>
                        </button>
                    </form>
                    <form method="post" action="{{ route('quick-login') }}" style="position:relative">@csrf
                        <input type="hidden" name="role" value="School Admin">
                        <span class="auth-demo-pill">MOST EXPLORED</span>
                        <button type="submit" class="auth-demo-card">
                            <span class="auth-demo-title"><x-erp-icon name="school"/> School Admin</span>
                            <small class="auth-demo-desc">One school, end to end</small>
                            <span class="auth-demo-link">Open panel →</span>
                        </button>
                    </form>
                </div>

                <form method="post" action="{{ route('quick-login') }}">@csrf
                    <input type="hidden" name="role" value="Branch Admin">
                    <button type="submit" class="auth-branch-btn">
                        <span><strong>Branch Admin</strong> <small style="color:#64748b">— head office, many schools</small></span>
                        <span style="color:#0284c7;font-weight:800">›</span>
                    </button>
                </form>

                <small class="auth-also-label">ALSO INCLUDED</small>
                <div class="auth-also-grid">
                    @foreach(['Teacher', 'Accountant', 'Student / Parent'] as $r)
                        <form method="post" action="{{ route('quick-login') }}">@csrf
                            <input type="hidden" name="role" value="{{ $r }}">
                            <button type="submit" class="auth-role-chip">{{ $r }}</button>
                        </form>
                    @endforeach
                </div>
            @endif

            @if(app()->environment('local') && in_array(request()->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true) && !\App\Models\User::exists())
                <p class="auth-footer-link">
                    New to JUST eCAMPUS? <a href="{{ route('setup') }}">Create your school account →</a>
                </p>
            @endif
        </div>
    </section>
</main>
@endsection
