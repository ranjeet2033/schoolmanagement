@extends('erp.layout')
@section('title', 'Apps Center')
@section('content')
<div class="page-heading">
    <div><h1>Apps Center</h1><p>Mobile apps &amp; Windows Biometric Sync Agent distribution hub.</p></div>
</div>

<div class="grid-3">
    @foreach([
        ['Parent & Student App', 'Flutter Mobile App (iOS & Android)', 'Real-time attendance, fees, timetable, homework, and GPS bus tracking.', 'cyan', 'users'],
        ['Staff & Admin App', 'Flutter Mobile App (iOS & Android)', 'Mark attendance, enter exam marks, approve gate passes, and chat.', 'violet', 'badge'],
        ['Dedicated Driver GPS App', 'Flutter GPS Tracking App', 'Live route tracking via OpenStreetMap and student boarding alerts.', 'amber', 'bus'],
        ['ProjectWorlds Biometric Agent', 'Windows Desktop (.EXE, .NET 8.0)', 'Syncs ZKTeco & eSSL ADMS attendance punches directly to the cloud.', 'green', 'lock'],
    ] as [$title, $sub, $desc, $col, $ico])
        <section class="card card-body">
            <span class="tile-icon {{ $col }}" style="margin-bottom:12px"><x-erp-icon :name="$ico"/></span>
            <h2 style="margin-bottom:4px">{{ $title }}</h2>
            <small style="color:var(--muted);display:block;margin-bottom:10px">{{ $sub }}</small>
            <p style="font-size:13px;color:var(--muted);margin-bottom:14px">{{ $desc }}</p>
            @if(auth()->user()->hasPermission('platform.settings'))
                <a href="{{ route('platform.settings', ['section' => 'app-branding']) }}" class="button btn-cyan">Configure &amp; Links</a>
            @endif
        </section>
    @endforeach
</div>
@endsection
