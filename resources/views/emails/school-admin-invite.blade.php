<div style="font-family:Segoe UI,Arial,sans-serif;max-width:560px;margin:0 auto;padding:24px;color:#0f172a">
    <h2 style="margin:0 0 10px">Welcome to JUST eCAMPUS</h2>
    <p>Hello {{ $adminName }},</p>
    <p>Your School Administrator account for <strong>{{ $schoolName }}</strong> is ready. Use the one-time link below to set your password (expires {{ $expiresAtFormatted }}):</p>
    <p style="margin:20px 0">
        <a href="{{ $inviteUrl }}" style="display:inline-block;background:#0284c7;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none;font-weight:700">Set Password &amp; Activate</a>
    </p>
    <p style="font-size:12px;color:#64748b">If the button does not work, copy this URL: {{ $inviteUrl }}</p>
</div>
