@extends('erp.layout')
@section('title', 'Set Admin Password')
@section('content')
<main class="auth-shell" style="grid-template-columns:1fr;max-width:480px;margin:48px auto">
    <section class="auth-card">
        <div class="auth-card-head">
            <h2>Set Your Password</h2>
            <p>Activate School Admin access for <strong>{{ $invite->school_name }}</strong> ({{ $invite->email }})</p>
        </div>

        @if($errors->any())
            <div class="auth-alert error" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="post" action="{{ route('invite.accept', $token) }}">
            @csrf
            <div class="auth-field">
                <label class="auth-field-label" for="inv-password">New Password *</label>
                <div class="auth-input-wrap">
                    <input id="inv-password" type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="Minimum 8 characters">
                </div>
            </div>
            <div class="auth-field">
                <label class="auth-field-label" for="inv-password-conf">Confirm Password *</label>
                <div class="auth-input-wrap">
                    <input id="inv-password-conf" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" placeholder="Re-enter password">
                </div>
            </div>
            <button type="submit" class="auth-submit">Set Password &amp; Continue →</button>
        </form>
    </section>
</main>
@endsection
