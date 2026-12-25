@extends('erp.layout')
@section('title', 'ID Cards Generator')
@section('content')
<div class="page-heading">
    <div>
        <div class="eyebrow">Smart Campus Identity</div>
        <h1>ID Cards Generator</h1>
        <p>Printable Student &amp; Staff smart ID cards with scannable QR verification passes.</p>
    </div>
    <div class="heading-actions no-print">
        <a href="{{ route('suite.id-cards', ['type' => 'students']) }}" class="button {{ $type === 'students' ? 'btn-cyan' : 'secondary' }}">Students</a>
        @if(auth()->user()->hasPermission('module.staff'))
            <a href="{{ route('suite.id-cards', ['type' => 'staff']) }}" class="button {{ $type === 'staff' ? 'btn-cyan' : 'secondary' }}">Staff</a>
        @endif
        @if(auth()->user()->hasPermission('module.attendance'))
            <a href="{{ route('suite.smart-attendance') }}" class="button secondary">QR Attendance</a>
        @endif
        <button type="button" class="button btn-orange" onclick="window.print()">Print Cards</button>
    </div>
</div>

<div class="insights-grid no-print" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:14px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">CARDS READY</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($records->count()) }}</strong></div>
    <div class="card card-body"><small style="color:#0284c7;font-weight:700">CARD TEMPLATE</small><strong style="font-size:20px;color:#0284c7;margin-top:4px;display:block">{{ $type === 'staff' ? 'Staff ID' : 'Student ID' }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">SCHOOLS</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($records->pluck('school_id')->unique()->count()) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">QR VERIFICATION</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">Enabled</strong></div>
</div>

<section class="card card-body no-print" style="margin-bottom:16px">
    <form method="get" action="{{ route('suite.id-cards') }}" class="record-filters" style="margin:0;padding:0;border:0">
        <input type="hidden" name="type" value="{{ $type }}">
        <input type="search" name="q" value="{{ $q ?? '' }}" placeholder="{{ $type === 'staff' ? 'Search staff name or email...' : 'Search student name, admission, guardian...' }}">
        @if($type === 'students' && !empty($classes) && $classes->count() > 0 && auth()->user()->linkedStudentIds() === null)
            <select name="class_id" aria-label="Filter by class">
                <option value="">All classes</option>
                @foreach($classes as $cl)
                    <option value="{{ $cl->id }}" @selected(($classId ?? 0) === (int) $cl->id)>{{ $cl->name }}</option>
                @endforeach
            </select>
        @elseif($type === 'staff')
            <select name="position" aria-label="Filter by position">
                <option value="">All positions</option>
                @foreach(['Teacher', 'Administrator', 'Accountant', 'Support'] as $pos)
                    <option value="{{ $pos }}" @selected(($position ?? '') === $pos)>{{ $pos }}</option>
                @endforeach
            </select>
        @endif
        <button type="submit" class="button secondary">Apply</button>
        @if(($q ?? '') !== '' || ($classId ?? 0) > 0 || ($position ?? '') !== '')
            <a class="text-link" href="{{ route('suite.id-cards', ['type' => $type]) }}">Clear</a>
        @endif
    </form>
</section>

<div class="id-cards-grid">
    @forelse($records as $rec)
        @php
            $sch = $schools[$rec->school_id] ?? null;
            $cls = ($type === 'students' && isset($classMap) && !empty($rec->class_id)) ? ($classMap[$rec->class_id] ?? null) : null;
            $qrPayload = $type === 'staff' ? ('STAFF-' . $rec->id) : (string) ($rec->admission ?? $rec->id);
            $bandGradient = $type === 'staff' ? 'linear-gradient(135deg,#0f766e,#0d9488)' : 'linear-gradient(135deg,#0284c7,#4f46e5)';
        @endphp
        <article class="card id-card-tile">
            <div class="id-card-band" style="background:{{ $bandGradient }}">
                <span class="id-card-school">{{ $sch->name ?? 'Multi School ERP' }}</span>
                <span class="id-card-role-pill">{{ $type === 'staff' ? 'STAFF PASS' : 'STUDENT ID' }}</span>
            </div>
            <div class="id-card-body">
                <div class="id-card-ident">
                    <div class="avatar id-card-avatar" style="background:{{ $bandGradient }}">{{ mb_strtoupper(mb_substr($rec->name, 0, 2)) }}</div>
                    <div style="min-width:0;text-align:left">
                        <strong class="id-card-name">{{ $rec->name }}</strong>
                        <span class="badge {{ $type === 'staff' ? 'teal' : 'blue' }}" style="margin-top:4px">
                            {{ $type === 'staff' ? ($rec->position ?? 'Staff') : ($cls->name ?? 'Student') }}
                        </span>
                    </div>
                </div>

                <div class="id-card-meta">
                    @if($type === 'staff')
                        <div><small>Staff ID</small><strong>#{{ $rec->id }}</strong></div>
                        <div><small>Email</small><strong style="word-break:break-all">{{ $rec->email ?? '—' }}</strong></div>
                    @else
                        <div><small>Admission</small><strong><code>{{ $rec->admission ?? $rec->id }}</code></strong></div>
                        <div><small>Guardian</small><strong>{{ $rec->guardian ?: '—' }}</strong></div>
                        <div><small>Phone</small><strong>{{ $rec->phone ?: '—' }}</strong></div>
                    @endif
                </div>

                <div class="id-card-qr-box">
                    <div class="id-card-qr-svg">
                        {!! \App\Support\QrSvg::render($qrPayload, 68) !!}
                    </div>
                    <div style="text-align:left;min-width:0">
                        <strong style="display:block;font-size:11px;color:var(--ink)">Verified Smart Pass</strong>
                        <small style="display:block;font-size:10px;color:var(--muted)">ID #{{ $rec->id }} · {{ $sch->city ?? 'Campus' }}</small>
                        <code style="font-size:10px">{{ $qrPayload }}</code>
                    </div>
                </div>
            </div>
        </article>
    @empty
        <p class="card empty" style="grid-column:1/-1">No matching ID card records found.</p>
    @endforelse
</div>

<style>
.id-cards-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
.id-card-tile{overflow:hidden;border:1px solid var(--line);border-radius:12px;break-inside:avoid;page-break-inside:avoid}
.id-card-band{color:#fff;padding:10px 14px;display:flex;justify-content:space-between;align-items:center;gap:8px}
.id-card-school{font-size:11px;font-weight:800;letter-spacing:.04em;text-transform:uppercase;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.id-card-role-pill{font-size:9.5px;font-weight:800;background:rgba(255,255,255,.22);padding:2px 7px;border-radius:999px;flex-shrink:0}
.id-card-body{padding:14px;display:grid;gap:12px}
.id-card-ident{display:flex;align-items:center;gap:12px}
.id-card-avatar{width:48px;height:48px;font-size:16px;color:#fff;flex-shrink:0;display:grid;place-items:center;border-radius:50%;font-weight:800}
.id-card-name{display:block;font-size:15px;line-height:1.25;color:var(--ink)}
.id-card-meta{display:grid;gap:5px;padding:10px;border-radius:8px;background:var(--canvas);border:1px solid var(--line);font-size:12px;text-align:left}
.id-card-meta>div{display:flex;justify-content:space-between;gap:8px;align-items:center}
.id-card-meta small{color:var(--muted);font-weight:600}
.id-card-qr-box{display:flex;align-items:center;gap:12px;border:1px dashed var(--line);border-radius:8px;padding:8px 10px;background:var(--panel)}
.id-card-qr-svg{padding:4px;background:#fff;border:1px solid var(--line);border-radius:6px;flex-shrink:0;line-height:0}
@media(max-width:1020px){.id-cards-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:640px){.id-cards-grid{grid-template-columns:1fr}}
@media print{.id-cards-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}}
</style>
@endsection
