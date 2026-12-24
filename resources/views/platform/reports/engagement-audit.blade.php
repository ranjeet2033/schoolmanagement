@extends('erp.layout')
@section('title', 'Module Engagement Audit')
@section('content')
<div class="page-heading">
    <div><h1>Module Engagement Audit</h1></div>
    <div class="heading-actions">
        @if(auth()->user()->hasPermission('platform.schools'))
            <a href="{{ route('erp.export', 'schools') }}" class="button" style="background:#16a34a;color:#fff"><x-erp-icon name="download"/> Export Audit</a>
        @endif
    </div>
</div>

<section class="card">
    <header class="card-header">
        <div><h2>Feature Adoption &amp; Audit</h2></div>
        <span class="badge gray">Auditing {{ count($audits) }} Institutions</span>
    </header>
    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Institution Name</th><th>Integration Score</th><th>Status</th><th>Academic</th><th>Communication</th><th>Logistics</th><th>Recent Activity</th></tr></thead>
            <tbody>
                @foreach($audits as $idx => $a)
                    <tr>
                        <td>{{ $idx + 1 }}.</td>
                        <td><strong>{{ $a->name }}</strong><small style="display:block;color:var(--muted)">{{ $a->subdomain ?: 'school' }}</small></td>
                        <td><strong>{{ $a->score }}</strong>/100</td>
                        <td><span class="badge {{ $a->score >= 50 ? 'blue' : 'cyan' }}">{{ $a->score >= 50 ? 'ACTIVE' : 'ONBOARDING' }}</span></td>
                        <td><span class="badge gray">{{ $a->academic }}</span></td>
                        <td><span class="badge gray">{{ $a->communication }}</span></td>
                        <td><span class="badge gray">{{ $a->logistics }}</span></td>
                        <td>
                            @if($a->score > 0)
                                <span style="color:#16a34a;font-weight:700">● Active</span>
                            @else
                                <span style="color:#dc2626;font-weight:700">● Dormant</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection
