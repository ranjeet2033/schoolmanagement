<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Certificate Verification — {{ $code }}</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:#f1f5f9;color:#0f172a;padding:28px 16px;min-height:100vh;display:flex;align-items:center;justify-content:center}
        .verify-card{width:100%;max-width:560px;background:#fff;border:1px solid #e2e8f0;border-radius:14px;box-shadow:0 12px 30px rgba(15,23,42,.08);overflow:hidden}
        .verify-head{padding:20px 24px;display:flex;align-items:center;justify-content:space-between;gap:12px;border-bottom:1px solid #e2e8f0}
        .badge{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:999px;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.04em}
        .badge-valid{background:#dcfce7;color:#15803d}
        .badge-revoked{background:#fee2e2;color:#b91c1c}
        .badge-missing{background:#fef3c7;color:#b45309}
        .verify-body{padding:24px}
        .verify-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin-top:16px}
        .kv{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:10px 12px}
        .kv small{display:block;font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.04em}
        .kv strong{display:block;margin-top:4px;font-size:14px;color:#0f172a;word-break:break-word}
        .verify-foot{padding:14px 24px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:12px;color:#64748b;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
        @media(max-width:520px){.verify-grid{grid-template-columns:1fr}}
    </style>
</head>
<body>
    <main class="verify-card">
        <div class="verify-head">
            <div>
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#64748b">Official QR Verification</div>
                <h1 style="margin:4px 0 0;font-size:19px">Certificate Registry Check</h1>
            </div>
            @if(!$certificate)
                <span class="badge badge-missing">Not Registered</span>
            @elseif($certificate->status === 'revoked')
                <span class="badge badge-revoked">Revoked</span>
            @else
                <span class="badge badge-valid">Verified Authentic</span>
            @endif
        </div>

        <div class="verify-body">
            @if(!$certificate)
                <p style="margin:0;line-height:1.6;color:#475569">
                    No issued certificate matching code <code>{{ $code }}</code> was found in the official register.
                    If this is a draft preview, ask the school office to formally issue &amp; register the certificate first.
                </p>
            @else
                @if($certificate->status === 'revoked')
                    <div style="padding:10px 12px;border-radius:8px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-size:13px;margin-bottom:14px">
                        This certificate was <strong>revoked</strong>{{ $certificate->revoked_at ? ' on ' . \Illuminate\Support\Carbon::parse($certificate->revoked_at)->format('d M, Y') : '' }} and is no longer valid.
                    </div>
                @endif
                <div class="verify-grid">
                    <div class="kv"><small>Certificate Code</small><strong><code>{{ $certificate->certificate_code }}</code></strong></div>
                    <div class="kv"><small>Certificate Type</small><strong>{{ $certificate->template_name }}</strong></div>
                    <div class="kv"><small>Student Name</small><strong>{{ $certificate->student_name }}</strong></div>
                    <div class="kv"><small>Admission No</small><strong>{{ $certificate->student_admission }}</strong></div>
                    <div class="kv"><small>Class / Grade</small><strong>{{ $certificate->class_name ?? '—' }}</strong></div>
                    <div class="kv"><small>Academic Session</small><strong>{{ $certificate->academic_session }}</strong></div>
                    <div class="kv"><small>Institution</small><strong>{{ $certificate->school_name ?? 'Multi School ERP' }}{{ !empty($certificate->school_city) ? ', ' . $certificate->school_city : '' }}</strong></div>
                    <div class="kv"><small>Issue Date</small><strong>{{ \Illuminate\Support\Carbon::parse($certificate->issue_date)->format('d M, Y') }}</strong></div>
                    @if(!empty($certificate->purpose))
                        <div class="kv" style="grid-column:1/-1"><small>Purpose / Achievement</small><strong>{{ $certificate->purpose }}</strong></div>
                    @endif
                </div>
            @endif
        </div>

        <div class="verify-foot">
            <span>Code: <code>{{ $code }}</code></span>
            <span>{{ now()->format('d M, Y H:i') }}</span>
        </div>
    </main>
</body>
</html>
