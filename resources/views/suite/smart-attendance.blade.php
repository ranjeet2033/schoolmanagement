@extends('erp.layout')
@section('title', 'QR & Biometric Attendance')
@section('content')
<div class="page-heading">
    <div><h1>QR Code &amp; Biometric Attendance</h1><p>Scan admission ID for QR/Face/Fingerprint check-in and inspect ADMS punch logs.</p></div>
    <div class="heading-actions"><a href="{{ route('erp.index', 'biometric_devices') }}" class="button secondary">← Biometric Devices</a></div>
</div>

<div class="grid-sidebar">
    <section class="card">
        <header class="card-header"><div><h2>Recent Punch Logs</h2></div></header>
        <div class="table-wrap">
            <table><thead><tr><th>Student</th><th>Device</th><th>Mode</th><th>Punched At</th></tr></thead><tbody>
                @forelse($logs as $l)
                    <tr><td><strong>{{ $l->student_name ?? 'Unknown' }}</strong></td><td><code>{{ $l->device_serial }}</code></td><td><span class="badge cyan">{{ $l->punch_mode }}</span></td><td>{{ $l->punched_at }}</td></tr>
                @empty
                    <tr><td colspan="4" class="empty">No biometric or QR punches recorded yet.</td></tr>
                @endforelse
            </tbody></table>
        </div>
    </section>

    <section class="card" style="align-self:start">
        <header class="card-header"><div><h2>QR / Biometric Check-in</h2></div></header>
        <form method="post" action="{{ route('suite.smart-attendance.checkin') }}" class="card-body">
            @csrf
            <div class="form-grid" style="grid-template-columns:1fr">
                <label>Student Admission No *<input type="text" name="admission" required placeholder="e.g. YUG-101"></label>
                <label>Punch Mode<select name="punch_mode"><option>QR</option><option>Fingerprint</option><option>Face</option></select></label>
            </div>
            <button type="submit" class="button primary" style="width:100%">Mark Present</button>
        </form>
    </section>
</div>
@endsection
