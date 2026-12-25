@extends('erp.layout')
@section('title', 'Certificate Generator')
@section('content')
@php
    $u = auth()->user();
    $canWrite = $u && $u->hasPermission('records.write');
    $accent = $templateMeta['accent'] ?? '#0284c7';
    $formattedIssueDate = \Illuminate\Support\Carbon::parse($issueDate)->format('d M, Y');
    $schoolInitials = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $school->name ?? 'ERP') ?: 'ERP', 0, 2));
@endphp

<div class="page-heading no-print">
    <div>
        <h1>Certificates &amp; Documents Studio</h1>
        <p>Preview, issue, register, and print QR-verified student certificates across institutional templates.</p>
    </div>
    <div class="heading-actions">
        @if($u && $u->hasPermission('module.results'))
            <a href="{{ route('erp.index', 'results') }}" class="button secondary">Results &amp; Marks</a>
            <a href="{{ route('suite.hpc') }}" class="button secondary">HPC Cards</a>
        @endif
        @if($u && $u->hasPermission('module.students'))
            <a href="{{ route('suite.id-cards') }}" class="button secondary">ID Cards</a>
            <a href="{{ route('erp.index', 'students') }}" class="button secondary">Students</a>
        @endif
        @if($student)
            <button type="button" class="button btn-cyan" onclick="window.print()">Print Certificate</button>
        @endif
    </div>
</div>

@if(session('status'))
    <div class="flash ok no-print" style="margin-bottom:14px">{{ session('status') }}</div>
@endif

<section class="cert-kpi-grid no-print" style="margin-bottom:16px">
    <div class="card card-body">
        <small class="cert-kpi-label" style="color:#0284c7">ELIGIBLE STUDENTS</small>
        <strong class="cert-kpi-value">{{ number_format($summary['students_count']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="cert-kpi-label" style="color:#059669">ISSUED CERTIFICATES</small>
        <strong class="cert-kpi-value" style="color:#059669">{{ number_format($summary['issued_total']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="cert-kpi-label" style="color:#7c3aed">ISSUED THIS MONTH</small>
        <strong class="cert-kpi-value" style="color:#7c3aed">{{ number_format($summary['issued_month']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="cert-kpi-label" style="color:#d97706">TEMPLATE DESIGNS</small>
        <strong class="cert-kpi-value" style="color:#d97706">{{ number_format($summary['templates_count']) }}</strong>
    </div>
</section>

<div class="cert-studio-grid">
    {{-- Controls Panel --}}
    <aside class="card no-print">
        <header class="card-header">
            <div>
                <h2>Certificate Builder</h2>
                <small style="color:var(--muted)">Filter student, customize details, preview, or register</small>
            </div>
        </header>
        <div class="card-body">
            <form method="get" action="{{ route('suite.certificates') }}" id="cert-preview-form" style="display:grid;gap:12px">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                    <div>
                        <label class="cert-label">Class Filter</label>
                        <select name="class_id" class="cert-input" onchange="this.form.submit()">
                            <option value="">All Classes</option>
                            @foreach($classes as $cl)
                                <option value="{{ $cl->id }}" @selected($classId === (int) $cl->id)>{{ $cl->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="cert-label">Search Student</label>
                        <input type="text" name="q" value="{{ $search }}" placeholder="Name or admission..." class="cert-input">
                    </div>
                </div>

                <div>
                    <label class="cert-label">Student *</label>
                    <select name="student_id" id="cert-student-select" class="cert-input" onchange="this.form.submit()">
                        @forelse($students as $st)
                            <option value="{{ $st->id }}" @selected($student && (int) $student->id === (int) $st->id)>
                                {{ $st->name }} ({{ $st->admission }})
                            </option>
                        @empty
                            <option value="">No matching students</option>
                        @endforelse
                    </select>
                </div>

                <div>
                    <label class="cert-label">Certificate Template *</label>
                    <select name="template" id="cert-template-select" class="cert-input">
                        @foreach($certificateTemplates as $tplName => $meta)
                            <option value="{{ $tplName }}" @selected($selectedTpl === $tplName)>{{ $tplName }}</option>
                        @endforeach
                    </select>
                    <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px">
                        @foreach(array_slice($certificateTemplates, 0, 5, true) as $tplName => $meta)
                            <button type="button"
                                class="cert-chip {{ $selectedTpl === $tplName ? 'is-active' : '' }}"
                                style="--chip-accent:{{ $meta['accent'] }}"
                                onclick="document.getElementById('cert-template-select').value={{ json_encode($tplName) }};document.getElementById('cert-preview-form').submit();">
                                {{ $meta['badge'] }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                    <div>
                        <label class="cert-label">Academic Session</label>
                        <input type="text" name="session" id="cert-session-input" value="{{ $session }}" placeholder="2026–27" class="cert-input">
                    </div>
                    <div>
                        <label class="cert-label">Issue Date</label>
                        <input type="date" name="issue_date" id="cert-date-input" value="{{ $issueDate }}" class="cert-input">
                    </div>
                </div>

                <div>
                    <label class="cert-label">Purpose / Achievement (optional)</label>
                    <input type="text" name="purpose" id="cert-purpose-input" value="{{ $purpose }}" placeholder="e.g. Scholarship / Passport / Top Rank" class="cert-input">
                </div>

                <div>
                    <label class="cert-label">Remarks / Conduct Note (optional)</label>
                    <textarea name="remarks" id="cert-remarks-input" rows="2" placeholder="e.g. Exemplary conduct and 96% attendance." class="cert-input">{{ $remarks }}</textarea>
                </div>

                <div>
                    <label class="cert-label">Authorized Signatory</label>
                    <select name="signatory" id="cert-signatory-input" class="cert-input">
                        @foreach(['Principal', 'Head of Institution', 'Director', 'Controller of Examinations'] as $sig)
                            <option value="{{ $sig }}" @selected($signatory === $sig)>{{ $sig }}</option>
                        @endforeach
                    </select>
                </div>

                <div style="display:flex;gap:8px;flex-wrap:wrap;padding-top:4px">
                    <button type="submit" class="button btn-orange" style="flex:1">Update Preview</button>
                    @if($search !== '' || $classId)
                        <a href="{{ route('suite.certificates') }}" class="button secondary">Reset</a>
                    @endif
                </div>
            </form>

            @if($canWrite && $student)
                <form method="post" action="{{ route('suite.certificates.issue') }}" id="cert-issue-form" style="margin-top:12px;padding-top:12px;border-top:1px solid var(--line)">
                    @csrf
                    <input type="hidden" name="student_id" value="{{ $student->id }}">
                    <input type="hidden" name="template" id="issue-template" value="{{ $selectedTpl }}">
                    <input type="hidden" name="academic_session" id="issue-session" value="{{ $session }}">
                    <input type="hidden" name="issue_date" id="issue-date" value="{{ $issueDate }}">
                    <input type="hidden" name="purpose" id="issue-purpose" value="{{ $purpose }}">
                    <input type="hidden" name="remarks" id="issue-remarks" value="{{ $remarks }}">
                    <input type="hidden" name="signatory" id="issue-signatory" value="{{ $signatory }}">
                    <button type="submit" class="button btn-cyan" style="width:100%"
                        onclick="
                            document.getElementById('issue-template').value = document.getElementById('cert-template-select').value;
                            document.getElementById('issue-session').value = document.getElementById('cert-session-input').value;
                            document.getElementById('issue-date').value = document.getElementById('cert-date-input').value;
                            document.getElementById('issue-purpose').value = document.getElementById('cert-purpose-input').value;
                            document.getElementById('issue-remarks').value = document.getElementById('cert-remarks-input').value;
                            document.getElementById('issue-signatory').value = document.getElementById('cert-signatory-input').value;
                        ">
                        Issue &amp; Register Certificate
                    </button>
                    <small style="display:block;color:var(--muted);margin-top:6px;text-align:center">
                        Generates a unique QR-verifiable serial code in the official register.
                    </small>
                </form>
            @endif
        </div>
    </aside>

    {{-- Certificate Preview Canvas --}}
    <div>
        @if($student)
            <div class="no-print" style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:10px">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                    @if($activeIssued && $activeIssued->status === 'revoked')
                        <span class="cert-status-pill is-revoked">REVOKED &bull; {{ $activeIssued->certificate_code }}</span>
                    @elseif($activeIssued)
                        <span class="cert-status-pill is-issued">REGISTERED &bull; {{ $activeIssued->certificate_code }}</span>
                    @else
                        <span class="cert-status-pill is-draft">DRAFT PREVIEW &bull; Issue to activate public QR verification</span>
                    @endif
                </div>
                <div style="display:flex;gap:8px;align-items:center">
                    <a href="{{ $verifyUrl }}" target="_blank" rel="noopener" class="button secondary" style="padding:5px 10px;font-size:12px">Open Verify Page</a>
                    <button type="button" class="button btn-cyan" style="padding:5px 12px;font-size:12px" onclick="window.print()">Print</button>
                </div>
            </div>

            <section class="cert-sheet" style="--cert-accent: {{ $accent }}">
                <div class="cert-sheet-inner">
                    <div class="cert-sheet-top">
                        <div class="cert-monogram">{{ $schoolInitials }}</div>
                        <div style="text-align:center;flex:1">
                            <div class="cert-school-name">{{ $school->name ?? 'Multi School ERP' }}</div>
                            @if(!empty($school->city))
                                <div class="cert-school-city">{{ $school->city }}</div>
                            @endif
                        </div>
                        <div class="cert-serial-box">
                            <small>Serial No.</small>
                            <code>{{ $previewCode }}</code>
                        </div>
                    </div>

                    <div class="cert-title-wrap">
                        <span class="cert-badge">{{ $templateMeta['subtitle'] ?? 'Official Academic Certificate' }}</span>
                        <h2 class="cert-title">{{ $selectedTpl }}</h2>
                    </div>

                    <div class="cert-body-copy">
                        @if(str_contains($selectedTpl, 'Transfer'))
                            This is to certify that <strong>{{ $student->name }}</strong>
                            (Admission No: <strong>{{ $student->admission }}</strong>),
                            ward of <strong>{{ $student->guardian ?: 'Parent / Guardian' }}</strong>,
                            was a bonafide student of <strong>{{ $class->name ?? 'Class' }}</strong>
                            at <strong>{{ $school->name ?? 'our institution' }}</strong> during the academic session
                            <strong>{{ $session }}</strong>. All institutional dues have been cleared and this Transfer Certificate is granted as per school records.
                        @elseif(str_contains($selectedTpl, 'Merit'))
                            This Certificate of Merit is proudly awarded to <strong>{{ $student->name }}</strong>
                            (Admission No: <strong>{{ $student->admission }}</strong>) of <strong>{{ $class->name ?? 'Class' }}</strong>
                            at <strong>{{ $school->name ?? 'our institution' }}</strong> in recognition of outstanding academic excellence
                            and commendable dedication during the academic session <strong>{{ $session }}</strong>.
                        @elseif(str_contains($selectedTpl, 'Course'))
                            This is to certify that <strong>{{ $student->name }}</strong>
                            (Admission No: <strong>{{ $student->admission }}</strong>),
                            enrolled in <strong>{{ $class->name ?? 'Class' }}</strong> at <strong>{{ $school->name ?? 'our institution' }}</strong>,
                            has successfully completed the prescribed curriculum and coursework requirements for the academic session
                            <strong>{{ $session }}</strong>.
                        @elseif(str_contains($selectedTpl, 'Character') || str_contains($selectedTpl, 'Conduct'))
                            This is to certify that <strong>{{ $student->name }}</strong>
                            (Admission No: <strong>{{ $student->admission }}</strong>),
                            ward of <strong>{{ $student->guardian ?: 'Parent / Guardian' }}</strong>,
                            of <strong>{{ $class->name ?? 'Class' }}</strong> at <strong>{{ $school->name ?? 'our institution' }}</strong>
                            for the session <strong>{{ $session }}</strong>, bears a good moral character and has maintained exemplary conduct.
                        @else
                            This is to certify that <strong>{{ $student->name }}</strong>
                            (Admission No: <strong>{{ $student->admission }}</strong>),
                            ward of <strong>{{ $student->guardian ?: 'Parent / Guardian' }}</strong>,
                            is a bonafide student of <strong>{{ $class->name ?? 'Class' }}</strong>
                            at <strong>{{ $school->name ?? 'our institution' }}</strong> for the academic session
                            <strong>{{ $session }}</strong>.
                        @endif
                    </div>

                    @if($purpose !== '' || $remarks !== '')
                        <div class="cert-extra-box">
                            @if($purpose !== '')
                                <div><strong>Purpose / Citation:</strong> {{ $purpose }}</div>
                            @endif
                            @if($remarks !== '')
                                <div><strong>Remarks:</strong> {{ $remarks }}</div>
                            @endif
                        </div>
                    @endif

                    <div class="cert-sheet-footer">
                        <div class="cert-sign-block">
                            <div class="cert-sign-line"></div>
                            <strong>Date of Issue</strong>
                            <span>{{ $formattedIssueDate }}</span>
                        </div>

                        <div class="cert-qr-block">
                            <div class="cert-qr-svg">
                                {!! \App\Support\QrSvg::render($verifyUrl, 76) !!}
                            </div>
                            <div class="cert-qr-meta">
                                <strong>QR Verified</strong>
                                <code>{{ $previewCode }}</code>
                                <span>Scan to verify authenticity</span>
                            </div>
                        </div>

                        <div class="cert-sign-block" style="text-align:right">
                            <div class="cert-sign-line" style="margin-left:auto"></div>
                            <strong>{{ $signatory }}</strong>
                            <span>{{ $school->name ?? 'Authorized Signatory' }}</span>
                        </div>
                    </div>
                </div>
            </section>
        @else
            <section class="card card-body" style="text-align:center;padding:42px 24px">
                <h2 style="margin:0 0 8px">No Students Available for Preview</h2>
                <p style="color:var(--muted);max-width:460px;margin:0 auto 16px">
                    No active students matched your current filter or school context. Clear the search filter or add a student to generate certificates.
                </p>
                <div style="display:flex;justify-content:center;gap:10px;flex-wrap:wrap">
                    <a href="{{ route('suite.certificates') }}" class="button secondary">Clear Filters</a>
                    @if($u && $u->hasPermission('module.students'))
                        <a href="{{ route('erp.index', 'students') }}" class="button btn-cyan">Open Students</a>
                    @endif
                </div>
            </section>
        @endif
    </div>
</div>

{{-- Issued Certificates Register --}}
<section class="card no-print" style="margin-top:18px">
    <header class="card-header">
        <div>
            <h2>Issued Certificates Register</h2>
            <small style="color:var(--muted)">Recent QR-registered certificates for the active school</small>
        </div>
    </header>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Student</th>
                    <th>Template</th>
                    <th>Session</th>
                    <th>Issue Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($issuedCertificates as $row)
                    <tr>
                        <td><code>{{ $row->certificate_code }}</code></td>
                        <td>
                            <strong>{{ $row->student_name }}</strong>
                            <div style="font-size:11px;color:var(--muted)">{{ $row->student_admission }}{{ $row->class_name ? ' · ' . $row->class_name : '' }}</div>
                        </td>
                        <td>{{ $row->template_name }}</td>
                        <td>{{ $row->academic_session }}</td>
                        <td>{{ \Illuminate\Support\Carbon::parse($row->issue_date)->format('d M, Y') }}</td>
                        <td>
                            @if($row->status === 'revoked')
                                <span class="badge danger">Revoked</span>
                            @else
                                <span class="badge ok">Issued</span>
                            @endif
                        </td>
                        <td>
                            <div class="row-actions" style="gap:6px">
                                <a href="{{ route('suite.certificates', ['cert_id' => $row->id]) }}" class="button secondary" style="padding:4px 9px;font-size:12px">Load</a>
                                <a href="{{ route('certificate.verify', ['code' => $row->certificate_code]) }}" target="_blank" rel="noopener" class="button secondary" style="padding:4px 9px;font-size:12px">Verify</a>
                                @if($canWrite && $row->status !== 'revoked')
                                    <form method="post" action="{{ route('suite.certificates.revoke', $row->id) }}" onsubmit="return confirm('Revoke certificate {{ $row->certificate_code }}?')">
                                        @csrf
                                        <button type="submit" class="button danger" style="padding:4px 9px;font-size:12px">Revoke</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty">No certificates have been formally registered yet. Use <strong>Issue &amp; Register Certificate</strong> above to create the first verified record.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<style>
.cert-kpi-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.cert-kpi-label{font-weight:700;letter-spacing:.04em}
.cert-kpi-value{font-size:20px;margin-top:4px;display:block}
.cert-studio-grid{display:grid;grid-template-columns:360px minmax(0,1fr);gap:18px;align-items:start}
.cert-label{display:block;font-size:12px;font-weight:600;margin-bottom:4px;color:var(--muted)}
.cert-input{width:100%;border:1px solid var(--line);border-radius:7px;padding:7px 10px;background:var(--panel);color:var(--ink);font:inherit}
.cert-chip{border:1px solid var(--line);background:var(--panel);color:var(--ink);border-radius:999px;padding:4px 10px;font-size:11px;font-weight:600;cursor:pointer}
.cert-chip.is-active{background:var(--chip-accent,#0284c7);border-color:var(--chip-accent,#0284c7);color:#fff}
.cert-status-pill{display:inline-flex;align-items:center;padding:4px 11px;border-radius:999px;font-size:11px;font-weight:700;letter-spacing:.03em}
.cert-status-pill.is-issued{background:#dcfce7;color:#15803d}
.cert-status-pill.is-revoked{background:#fee2e2;color:#b91c1c}
.cert-status-pill.is-draft{background:#fef3c7;color:#92400e}

.cert-sheet{background:#fff;color:#0f172a;border:8px double var(--cert-accent,#0284c7);border-radius:12px;padding:12px;box-shadow:0 10px 28px rgba(15,23,42,.08)}
.cert-sheet-inner{border:1.5px solid color-mix(in srgb,var(--cert-accent,#0284c7) 35%,transparent);border-radius:8px;padding:28px 32px;background:linear-gradient(180deg,#ffffff 0%,#f8fafc 100%)}
.cert-sheet-top{display:flex;align-items:center;justify-content:space-between;gap:14px;padding-bottom:16px;border-bottom:1px solid #e2e8f0}
.cert-monogram{width:48px;height:48px;border-radius:12px;background:var(--cert-accent,#0284c7);color:#fff;font-weight:800;font-size:18px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.cert-school-name{font-size:15px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--cert-accent,#0284c7)}
.cert-school-city{font-size:12px;color:#64748b;margin-top:2px}
.cert-serial-box{text-align:right;font-size:11px;color:#64748b;flex-shrink:0}
.cert-serial-box small{display:block;text-transform:uppercase;letter-spacing:.04em}
.cert-serial-box code{font-size:11px;color:#0f172a;font-weight:700}

.cert-title-wrap{text-align:center;margin:22px 0 18px}
.cert-badge{display:inline-block;padding:4px 12px;border-radius:999px;font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;background:color-mix(in srgb,var(--cert-accent,#0284c7) 12%,transparent);color:var(--cert-accent,#0284c7)}
.cert-title{font-size:28px;margin:10px 0 0;color:#0f172a;font-family:Georgia,'Times New Roman',serif}

.cert-body-copy{font-size:15px;line-height:1.85;max-width:620px;margin:0 auto 20px;text-align:center;color:#1e293b}
.cert-extra-box{max-width:580px;margin:0 auto 22px;padding:10px 14px;border-radius:8px;background:#f1f5f9;border-left:3px solid var(--cert-accent,#0284c7);font-size:13px;color:#334155;display:grid;gap:4px}

.cert-sheet-footer{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;margin-top:34px;padding-top:16px;border-top:1px solid #cbd5e1;font-size:12px}
.cert-sign-block{min-width:140px}
.cert-sign-line{width:130px;border-top:1px solid #64748b;margin-bottom:6px}
.cert-sign-block strong{display:block;color:#0f172a}
.cert-sign-block span{display:block;color:#64748b;font-size:11px;margin-top:2px}
.cert-qr-block{display:flex;align-items:center;gap:10px;border:1px dashed #94a3b8;padding:6px 10px;border-radius:8px;background:#fff}
.cert-qr-svg{line-height:0;flex-shrink:0}
.cert-qr-meta{display:grid;gap:2px;font-size:10px;color:#475569}
.cert-qr-meta strong{font-size:11px;color:#0f172a}
.cert-qr-meta code{font-size:10px;color:#0f172a}

@media(max-width:1024px){
    .cert-kpi-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
    .cert-studio-grid{grid-template-columns:1fr}
}
@media print{
    body{background:#fff !important}
    .cert-studio-grid{display:block}
    .cert-sheet{box-shadow:none;max-width:100%;margin:0;-webkit-print-color-adjust:exact;print-color-adjust:exact}
    .cert-sheet-footer{flex-wrap:nowrap}
}
</style>
@endsection
