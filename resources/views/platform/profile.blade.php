@extends('erp.layout')
@section('title', 'My Profile')
@section('content')
<div class="page-heading">
    <div>
        <h1>My Profile</h1>
        <p>Manage your account credentials and details</p>
    </div>
</div>

<div class="grid-2">
    <section class="card">
        <header class="card-header">
            <div><h2><x-erp-icon name="key" style="color:#6366f1"/> Change Password</h2></div>
        </header>
        <form method="post" action="{{ route('platform.profile.password') }}" class="card-body">
            @csrf @method('PUT')
            <div class="form-grid" style="grid-template-columns:1fr">
                <label>Current Password
                    <input type="password" name="current_password" placeholder="Enter your current password" required>
                </label>
                <label>New Password
                    <input type="password" name="password" placeholder="Enter a new, strong password (min 8 chars)" required minlength="8">
                </label>
                <label>Confirm New Password
                    <input type="password" name="password_confirmation" placeholder="Confirm the new password" required minlength="8">
                </label>
            </div>
            <div style="text-align:right">
                <button type="submit" class="button primary"><x-erp-icon name="lock"/> Update Password</button>
            </div>
        </form>
    </section>

    <section class="card">
        <header class="card-header">
            <div><h2><x-erp-icon name="user" style="color:#6366f1"/> Account Information</h2></div>
        </header>
        <form method="post" action="{{ route('platform.profile.update') }}" class="card-body">
            @csrf @method('PUT')
            <div class="form-grid" style="grid-template-columns:1fr">
                <label>Name
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required>
                </label>
                <label>Email Address
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required>
                </label>
                <div>
                    <span style="font-weight:650;font-size:12px;display:block;margin-bottom:6px">Role</span>
                    <div style="display:flex;align-items:center;gap:12px;padding:12px;border:1px solid var(--line);border-radius:8px;background:#f8fafc">
                        <span class="tile-icon violet"><x-erp-icon name="shield"/></span>
                        <div>
                            <strong style="display:block">{{ $user->role ?? 'Super Admin' }}</strong>
                            <small style="color:var(--muted)">Roles are managed by the system administrator.</small>
                        </div>
                    </div>
                </div>
            </div>
            <div style="text-align:right">
                <button type="submit" class="button primary"><x-erp-icon name="check"/> Save Changes</button>
            </div>
        </form>
    </section>
</div>
@endsection
