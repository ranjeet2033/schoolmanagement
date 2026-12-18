@extends('erp.layout')
@section('title', 'Data Explorer · '.$school->name)
@section('content')
@php
    $tenantCount = collect($tenantTables)->filter(fn($t) => $t === 'tenant')->count();
    $dependentCount = collect($tenantTables)->filter(fn($t) => $t === 'dependent')->count();
@endphp

<div class="page-heading">
    <div>
        <h1>Data Explorer: {{ $school->name }}</h1>
        <p>Read-only view scoped to <strong>{{ $school->name }}</strong> (ID: {{ $school->id }}). Only this school's tenant &amp; dependent tables are shown.</p>
    </div>
    <div class="heading-actions">
        <a class="button secondary" href="{{ route('platform.schools') }}">← Back to Schools</a>
    </div>
</div>

<div class="grid-4">
    <div class="kpi-solid blue"><small>Total rows (scoped)</small><strong>{{ number_format($totalRows) }}</strong></div>
    <div class="kpi-solid green"><small>Tables with data</small><strong>{{ $tablesWithData }}</strong></div>
    <div class="kpi-solid" style="background:#475569"><small>Tenant tables</small><strong>{{ $tenantCount }}</strong></div>
    <div class="kpi-solid" style="background:#eab308;color:#0f172a"><small>Dependent tables</small><strong>{{ $dependentCount }}</strong></div>
</div>

@if($activeTable)
    <section class="card" style="margin-bottom:16px">
        <header class="card-header">
            <div><h2>Table: <code>{{ $activeTable }}</code></h2><p>Showing up to 50 latest rows scoped to school #{{ $school->id }}</p></div>
            <a class="button secondary" href="{{ route('platform.schools.explorer', $school->id) }}">Close Table</a>
        </header>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        @forelse($columns as $col)
                            <th>{{ $col }}</th>
                        @empty
                            <th>Empty</th>
                        @endforelse
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            @foreach($columns as $col)
                                <td style="max-width:240px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ is_scalar($row->$col) || is_null($row->$col) ? $row->$col : json_encode($row->$col) }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td class="empty">No rows in <code>{{ $activeTable }}</code> for this school.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endif

<section class="card">
    <header class="card-header">
        <div><h2>Tables with data</h2></div>
        <form method="get" action="{{ route('platform.schools.explorer', $school->id) }}" class="row-actions">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Filter tables..." style="border:1px solid var(--line);border-radius:7px;padding:6px 10px">
            <button type="submit" class="button secondary" style="min-height:32px">Filter</button>
        </form>
    </header>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Table</th>
                    <th>Type</th>
                    <th>Rows</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($tableStats as $idx => $tbl)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td><strong>{{ $tbl['name'] }}</strong></td>
                        <td><span class="badge {{ $tbl['type'] === 'tenant' ? 'gray' : 'amber' }}">{{ $tbl['type'] }}</span></td>
                        <td><strong>{{ number_format($tbl['rows']) }}</strong></td>
                        <td>
                            <a class="button secondary" style="min-height:30px;padding:4px 10px;font-size:12px;color:#15803d;border-color:#86efac" href="{{ route('platform.schools.explorer', ['id' => $school->id, 'table' => $tbl['name']]) }}">
                                <x-erp-icon name="eye" style="width:14px;height:14px"/> Browse
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection
