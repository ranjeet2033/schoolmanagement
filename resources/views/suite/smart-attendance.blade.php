@extends('erp.layout')
@section('title', 'QR & Biometric Attendance')
@section('content')
@php
    $canWrite = auth()->user()->hasPermission('records.write');
    $exportParams = array_filter([
        'q' => request('q'),
        'punch_mode' => request('punch_mode'),
        'day' => request('day'),
        'export' => 'csv',
    ], fn ($v) => $v !== null && $v !== '');
@endphp
<div class="page-heading no-print">
    <div><h1>QR Code &amp; Biometric Attendance</h1><p>Scan student QR passes or enter admission ID for instant QR/Face/Fingerprint check-in.</p></div>
    <div class="heading-actions">
        <a href="{{ route('suite.smart-attendance', $exportParams) }}" class="button secondary">Export CSV</a>
        @if(auth()->user()->hasPermission('module.attendance'))
            <a href="{{ route('erp.index', 'attendance') }}" class="button secondary">Attendance Register</a>
        @endif
        @if(auth()->user()->hasPermission('module.students'))
            <a href="{{ route('suite.id-cards') }}" class="button secondary">Student ID Cards</a>
        @endif
        @if(auth()->user()->hasPermission('module.biometric_devices'))
            <a href="{{ route('erp.index', 'biometric_devices') }}" class="button secondary">Biometric Devices</a>
        @endif
    </div>
</div>

@if(!empty($summary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL PUNCHES</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($summary['total_punches']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">TODAY'S PUNCHES</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($summary['today_punches']) }}</strong></div>
    <div class="card card-body"><small style="color:#0891b2;font-weight:700">QR CHECK-INS</small><strong style="font-size:20px;color:#0891b2;margin-top:4px;display:block">{{ number_format($summary['qr_punches']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">REGISTERED DEVICES</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($summary['devices']) }}</strong></div>
</div>
@endif

<div class="{{ $canWrite ? 'grid-sidebar' : '' }} no-print">
    <section class="card">
        <header class="card-header"><div><h2>Recent Punch Logs</h2></div></header>
        <form method="get" action="{{ route('suite.smart-attendance') }}" class="record-filters" style="padding:12px 16px;border-bottom:1px solid var(--line)">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search student, admission, device...">
            <select name="punch_mode" aria-label="Filter by punch mode">
                <option value="">All modes</option>
                @foreach(['QR', 'Fingerprint', 'Face'] as $pm)<option value="{{ $pm }}" @selected(request('punch_mode') === $pm)>{{ $pm }}</option>@endforeach
            </select>
            <input type="date" name="day" value="{{ request('day') }}" aria-label="Filter by date" style="width:auto">
            <button class="button secondary">Apply</button>
            @if(request()->filled('q') || request()->filled('punch_mode') || request()->filled('day'))
                <a class="text-link" href="{{ route('suite.smart-attendance') }}">Clear</a>
            @endif
        </form>
        <div class="table-wrap">
            <table><thead><tr><th>Student</th><th>Admission</th><th>Device</th><th>Mode</th><th>Punched At</th>@if($canWrite)<th>Action</th>@endif</tr></thead><tbody>
                @forelse($logs as $l)
                    <tr>
                        <td><strong>{{ $l->student_name ?? 'Unknown' }}</strong></td>
                        <td><code>{{ $l->student_admission ?? '—' }}</code></td>
                        <td><code>{{ $l->device_serial }}</code></td>
                        <td><span class="badge cyan">{{ $l->punch_mode }}</span></td>
                        <td>{{ $l->punched_at }}</td>
                        @if($canWrite)
                            <td>
                                <form method="post" action="{{ route('suite.smart-attendance.destroy', $l->id) }}" onsubmit="return confirm('Delete this punch log?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="button danger" style="min-height:26px;padding:2px 8px;font-size:11px">Delete</button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $canWrite ? 6 : 5 }}" class="empty">No biometric or QR punches recorded yet.</td></tr>
                @endforelse
            </tbody></table>
        </div>
    </section>

    @if(auth()->user()->hasPermission('records.write'))
    <section class="card" style="align-self:start">
        <header class="card-header"><div><h2>QR / Biometric Check-in</h2></div></header>
        <form method="post" action="{{ route('suite.smart-attendance.checkin') }}" id="qr-checkin-form" class="card-body">
            @csrf
            <div class="form-grid" style="grid-template-columns:1fr">
                @if($checkinSchools->isNotEmpty())
                    <label>School
                        <select name="school_id" id="qr-school-picker">
                            <option value="">All schools</option>
                            @foreach($checkinSchools as $schoolId => $schoolName)
                                <option value="{{ $schoolId }}" @selected((string) old('school_id') === (string) $schoolId)>{{ $schoolName }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                @if($students->count() > 0)
                    <label>Quick Select Student
                        <select id="qr-student-picker">
                            <option value="">-- Choose student or scan below --</option>
                            @foreach($students as $stu)
                                <option value="{{ $stu->id }}" data-admission="{{ $stu->admission }}" data-school="{{ $stu->school_id }}">{{ $stu->name }} ({{ $stu->admission }}){{ isset($checkinSchools[$stu->school_id]) ? ' · '.$checkinSchools[$stu->school_id] : '' }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                <label>Student Admission No / QR Payload *
                    <input type="text" id="qr-admission-input" name="admission" list="qr-students-list" value="{{ old('admission') }}" required placeholder="e.g. YUG-101">
                </label>
                @if($students->count() > 0)
                    <datalist id="qr-students-list">
                        @foreach($students as $stu)
                            <option value="{{ $stu->admission }}">{{ $stu->name }}</option>
                        @endforeach
                    </datalist>
                @endif
                <label>Punch Mode
                    <select name="punch_mode">
                        <option value="QR">QR</option>
                        <option value="Fingerprint">Fingerprint</option>
                        <option value="Face">Face</option>
                    </select>
                </label>
                @if($devices->count() > 0)
                    <label>Device / Gate
                        <select name="device_serial">
                            <option value="">Auto (Default Gate)</option>
                            @foreach($devices as $dev)
                                <option value="{{ $dev->serial_number }}">{{ $dev->name }} ({{ $dev->serial_number }})</option>
                            @endforeach
                        </select>
                    </label>
                @endif
            </div>
            <button type="submit" class="button primary" style="width:100%;margin-bottom:8px">Mark Present</button>
            <button type="button" id="qr-cam-btn" class="button secondary" style="width:100%" onclick="toggleQrCamera()">Scan QR with Camera</button>
            <div id="qr-cam-wrap" style="display:none;margin-top:10px">
                <video id="qr-cam-video" playsinline muted style="width:100%;border-radius:8px;border:1px solid var(--line);background:#0f172a"></video>
                <small id="qr-cam-status" style="display:block;color:var(--muted);margin-top:4px"></small>
            </div>
        </form>
    </section>
    @endif
</div>

@if($passStudents->count() > 0)
<section class="card" style="margin-top:18px">
    <header class="card-header">
        <div><h2>Student QR Attendance Passes</h2><p style="font-size:12px;color:var(--muted);margin:2px 0 0">Scannable QR codes encoding each student's admission ID.</p></div>
        <button type="button" class="button secondary no-print" onclick="window.print()">Print QR Passes</button>
    </header>
    <div class="card-body">
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:12px">
            @foreach($passStudents as $stu)
                <div style="border:1px solid var(--line);border-radius:10px;padding:12px;text-align:center;background:var(--surface)">
                    <div style="display:inline-block;padding:6px;background:#fff;border:1px solid var(--line);border-radius:8px">
                        {!! \App\Support\QrSvg::render((string) $stu->admission, 88) !!}
                    </div>
                    <strong style="display:block;margin-top:8px;font-size:13px">{{ $stu->name }}</strong>
                    <code style="display:block;font-size:11px;margin:2px 0 8px">{{ $stu->admission }}</code>
                    @if(auth()->user()->hasPermission('records.write'))
                        <form method="post" action="{{ route('suite.smart-attendance.checkin') }}">
                            @csrf
                            <input type="hidden" name="admission" value="{{ $stu->admission }}">
                            <input type="hidden" name="school_id" value="{{ $stu->school_id }}">
                            <input type="hidden" name="punch_mode" value="QR">
                            <button type="submit" class="button secondary" style="width:100%;min-height:30px;font-size:12px">Check-in QR</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<script>
document.getElementById('qr-student-picker')?.addEventListener('change', (event) => {
    const option = event.target.selectedOptions[0];
    if (!option?.dataset.admission) return;
    document.getElementById('qr-admission-input').value = option.dataset.admission;
    const schoolPicker = document.getElementById('qr-school-picker');
    if (schoolPicker) schoolPicker.value = option.dataset.school;
});

let qrStream = null, qrTimer = null;
async function toggleQrCamera() {
    const wrap = document.getElementById('qr-cam-wrap');
    const video = document.getElementById('qr-cam-video');
    const status = document.getElementById('qr-cam-status');
    const btn = document.getElementById('qr-cam-btn');
    if (qrStream) {
        clearInterval(qrTimer);
        qrStream.getTracks().forEach(t => t.stop());
        qrStream = null;
        wrap.style.display = 'none';
        btn.textContent = 'Scan QR with Camera';
        return;
    }
    if (!('BarcodeDetector' in window) || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        wrap.style.display = 'block';
        video.style.display = 'none';
        status.textContent = 'Camera QR scanner is not supported in this browser. Use Quick Select or enter Admission ID above.';
        return;
    }
    try {
        qrStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
        video.style.display = 'block';
        video.srcObject = qrStream;
        await video.play();
        wrap.style.display = 'block';
        btn.textContent = 'Stop Camera';
        status.textContent = 'Point camera at a student QR pass...';
        const detector = new BarcodeDetector({ formats: ['qr_code'] });
        qrTimer = setInterval(async () => {
            if (!qrStream || video.readyState < 2) return;
            try {
                const codes = await detector.detect(video);
                if (codes.length > 0 && codes[0].rawValue) {
                    document.getElementById('qr-admission-input').value = codes[0].rawValue.trim();
                    toggleQrCamera();
                    document.getElementById('qr-checkin-form').submit();
                }
            } catch (e) {}
        }, 350);
    } catch (err) {
        wrap.style.display = 'block';
        video.style.display = 'none';
        status.textContent = 'Camera access denied or unavailable. Use Quick Select or enter Admission ID.';
    }
}
</script>
@endsection
