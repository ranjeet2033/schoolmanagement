@extends('erp.layout')
@section('title', 'API Docs')
@section('content')
<div class="page-heading">
    <div><h1>API Documentation</h1><p>REST endpoints for Multi School ERP v3.8.0 integrations &amp; mobile apps.</p></div>
</div>

<div class="grid-2">
    @foreach([
        ['GET', '/manage/{module}/export', 'Export any module (schools, students, fees, attendance) as UTF-8 CSV.'],
        ['GET', '/platform/schools/{id}/analytics', 'Retrieve school KPI metrics, setup status, and calendar events.'],
        ['POST', '/platform/schools/{id}/backups', 'Trigger an on-demand scoped JSON backup snapshot for a tenant school.'],
        ['GET', '/platform/schools/{id}/explorer', 'Inspect scoped tenant & dependent table row counts.'],
        ['POST', '/platform/schools/{id}/billing/invoices', 'Generate a new subscription or add-on invoice for a school.'],
        ['POST', '/platform/comms', 'Credit SMS, WhatsApp, or Email balance to a school wallet.'],
    ] as [$method, $path, $desc])
        <section class="card">
            <header class="card-header">
                <div><span class="badge {{ $method === 'GET' ? 'cyan' : 'green' }}">{{ $method }}</span> <code style="margin-left:8px">{{ $path }}</code></div>
            </header>
            <div class="card-body">
                <p style="color:var(--muted)">{{ $desc }}</p>
            </div>
        </section>
    @endforeach
</div>
@endsection
