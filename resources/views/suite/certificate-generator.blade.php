@extends('erp.layout')
@section('title', 'Certificate Generator')
@section('content')
<div class="page-heading no-print">
    <div><h1>Certificates &amp; Documents Generator</h1><p>Generate and print QR-verified student certificates.</p></div>
    <div class="heading-actions">
        <button type="button" class="button btn-cyan" onclick="window.print()">Print Certificate</button>
    </div>
</div>

<section class="card card-body no-print" style="margin-bottom:16px">
    <form method="get" action="{{ route('suite.certificates') }}" class="row-actions">
        <select name="student_id" style="border:1px solid var(--line);border-radius:7px;padding:7px 10px">
            @foreach($students as $st)<option value="{{ $st->id }}" @selected($student && $student->id === $st->id)>{{ $st->name }} ({{ $st->admission }})</option>@endforeach
        </select>
        <select name="template" style="border:1px solid var(--line);border-radius:7px;padding:7px 10px">
            @foreach(['Bonafide Student Certificate', 'Transfer Certificate (TC)', 'Merit Certificate', 'Course Completion Certificate', 'Character & Conduct Certificate'] as $tpl)
                <option @selected($selectedTpl === $tpl)>{{ $tpl }}</option>
            @endforeach
        </select>
        <button type="submit" class="button btn-orange">Preview Certificate</button>
    </form>
</section>

@if($student)
<section class="card" style="max-width:780px;margin:0 auto;border:6px double #0284c7;padding:36px;text-align:center">
    <small style="letter-spacing:.14em;text-transform:uppercase;color:#0284c7;font-weight:800">{{ $school->name ?? 'Multi School ERP' }}</small>
    <h2 style="font-size:28px;margin:10px 0 18px">{{ $selectedTpl }}</h2>
    <p style="font-size:15px;line-height:1.8;max-width:580px;margin:0 auto 28px">
        This is to certify that <strong>{{ $student->name }}</strong> (Admission No: <strong>{{ $student->admission }}</strong>),
        ward of <strong>{{ $student->guardian }}</strong>, is a bonafide student of <strong>{{ $class->name ?? 'Class' }}</strong>
        at <strong>{{ $school->name ?? 'our institution' }}</strong> for the academic session 2026–27.
    </p>
    <div style="display:flex;justify-content:space-between;align-items:end;margin-top:36px;padding-top:16px;border-top:1px solid var(--line);font-size:12px">
        <div><strong>Date:</strong> {{ now()->format('d M, Y') }}</div>
        <div style="border:1px dashed var(--line);padding:8px 14px;border-radius:6px">QR Verify: CERT-{{ $student->id }}-{{ date('Y') }}</div>
        <div><strong>Principal Signature</strong></div>
    </div>
</section>
@endif
@endsection
