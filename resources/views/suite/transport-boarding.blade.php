@extends('erp.layout')
@section('title', 'Transport Boarding Register')
@section('content')
@php
    $u = auth()->user();
    $canWrite = $u && $u->hasPermission('records.write');
    $exportParams = array_filter([
        'transport_id' => $transportId,
        'direction' => $direction,
        'date' => $date,
        'q' => $search,
        'export' => 'csv',
    ], fn ($v) => $v !== null && $v !== '');
@endphp

<div class="page-heading">
    <div>
        <h1>Transport Boarding Register</h1>
        <p>Daily student pickup &amp; drop boarding logs per bus route.</p>
    </div>
    <div class="heading-actions">
        <a href="{{ route('suite.transport-boarding', $exportParams) }}" class="button secondary">Export CSV</a>
        <a href="{{ route('erp.index', 'transport') }}" class="button secondary">&larr; Manage Routes</a>
    </div>
</div>

@if(session('status'))
    <div class="flash ok" style="margin-bottom:14px">{{ session('status') }}</div>
@endif
@if($errors->any())
    <div class="flash err" style="margin-bottom:14px">{{ $errors->first() }}</div>
@endif

<section class="tb-kpi-grid" style="margin-bottom:16px">
    <div class="card card-body">
        <small class="tb-kpi-label" style="color:#0284c7">ACTIVE ROUTES</small>
        <strong class="tb-kpi-value">{{ number_format($summary['total_routes']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="tb-kpi-label" style="color:#059669">TODAY'S BOARDINGS</small>
        <strong class="tb-kpi-value" style="color:#059669">{{ number_format($summary['today_total']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="tb-kpi-label" style="color:#0891b2">PICKUPS TODAY</small>
        <strong class="tb-kpi-value" style="color:#0891b2">{{ number_format($summary['today_pickups']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="tb-kpi-label" style="color:#d97706">DROPS TODAY</small>
        <strong class="tb-kpi-value" style="color:#d97706">{{ number_format($summary['today_drops']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="tb-kpi-label" style="color:#7c3aed">TOTAL LOGS</small>
        <strong class="tb-kpi-value" style="color:#7c3aed">{{ number_format($summary['total_logs']) }}</strong>
    </div>
</section>

@if($routes->isNotEmpty())
<section class="tb-cards-grid" style="margin-bottom:16px">
    @foreach($routes as $r)
        @php $isSelected = $transportId === (int) $r->id; @endphp
        <a href="{{ route('suite.transport-boarding', $isSelected ? [] : ['transport_id' => $r->id]) }}"
           class="card card-body tb-dir-card {{ $isSelected ? 'is-selected' : '' }}">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px">
                <div>
                    <strong style="font-size:14px;display:block;color:var(--ink)">{{ $r->name }}</strong>
                    <small style="color:var(--muted)">{{ $r->vehicle ?: 'Bus' }}{{ !empty($r->driver) ? ' · ' . $r->driver : '' }}</small>
                </div>
                <span class="badge {{ $r->today_count > 0 ? 'green' : 'cyan' }}">{{ $r->today_count }} today</span>
            </div>
        </a>
    @endforeach
</section>
@endif

<section class="card card-body" style="margin-bottom:16px">
    <form method="get" action="{{ route('suite.transport-boarding') }}" style="display:flex;flex-wrap:wrap;gap:10px;align-items:end">
        <label style="flex:1.2;min-width:170px">
            <span class="tb-filter-label">Route</span>
            <select name="transport_id" class="tb-input">
                <option value="">All Routes</option>
                @foreach($routes as $r)
                    <option value="{{ $r->id }}" @selected($transportId === (int) $r->id)>{{ $r->name }}</option>
                @endforeach
            </select>
        </label>
        <label style="min-width:130px">
            <span class="tb-filter-label">Direction</span>
            <select name="direction" class="tb-input">
                <option value="">All Directions</option>
                @foreach(['Pickup', 'Drop'] as $dir)
                    <option value="{{ $dir }}" @selected($direction === $dir)>{{ $dir }}</option>
                @endforeach
            </select>
        </label>
        <label style="min-width:140px">
            <span class="tb-filter-label">Date</span>
            <input type="date" name="date" value="{{ $date }}" class="tb-input">
        </label>
        <label style="flex:1.3;min-width:170px">
            <span class="tb-filter-label">Search</span>
            <input type="text" name="q" value="{{ $search }}" placeholder="Student, admission, route, vehicle..." class="tb-input">
        </label>
        <div style="display:flex;gap:8px">
            <button type="submit" class="button btn-cyan">Filter</button>
            @if($transportId || $direction !== '' || $date !== '' || $search !== '')
                <a href="{{ route('suite.transport-boarding') }}" class="button secondary">Reset</a>
            @endif
        </div>
    </form>
</section>

<div class="{{ $canWrite ? 'grid-sidebar' : '' }}">
    <section class="card">
        <header class="card-header">
            <div>
                <h2>Boarding Log</h2>
                <small style="color:var(--muted)">Showing {{ $boardings->count() }} {{ \Illuminate\Support\Str::plural('entry', $boardings->count()) }}</small>
            </div>
        </header>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Route</th>
                        <th>Student</th>
                        <th>Date</th>
                        <th>Direction</th>
                        <th>Status</th>
                        @if($canWrite)
                            <th>Action</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($boardings as $b)
                        <tr>
                            <td>
                                <strong>{{ $b->route_name }}</strong>
                                @if(!empty($b->route_vehicle))
                                    <div style="font-size:11px;color:var(--muted)">{{ $b->route_vehicle }}</div>
                                @endif
                            </td>
                            <td>
                                <strong>{{ $b->student_name }}</strong>
                                @if(!empty($b->student_admission))
                                    <div style="font-size:11px;color:var(--muted)">{{ $b->student_admission }}</div>
                                @endif
                            </td>
                            <td>{{ $b->boarding_date }}</td>
                            <td><span class="badge {{ $b->direction === 'Drop' ? 'amber' : 'cyan' }}">{{ $b->direction }}</span></td>
                            <td><span class="badge green">{{ $b->status }}</span></td>
                            @if($canWrite)
                                <td>
                                    <form method="post" action="{{ route('suite.transport-boarding.destroy', $b->id) }}" onsubmit="return confirm('Delete this boarding log?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="button danger" style="min-height:28px;padding:3px 9px;font-size:11px">Delete</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canWrite ? 6 : 5 }}" class="empty">No boarding logs matched your criteria.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if($canWrite)
        <section class="card" style="align-self:start">
            <header class="card-header">
                <div>
                    <h2>Mark Boarding</h2>
                    <small style="color:var(--muted)">Prevents duplicate same-day direction logs</small>
                </div>
            </header>
            @if($routes->isEmpty() || $students->isEmpty())
                <div class="card-body" style="text-align:center;padding:24px 16px">
                    <p style="color:var(--muted);margin:0 0 12px">
                        {{ $routes->isEmpty() ? 'No transport routes configured yet.' : 'No active students found.' }}
                    </p>
                    <a href="{{ route('erp.index', $routes->isEmpty() ? 'transport' : 'students') }}" class="button btn-cyan">
                        {{ $routes->isEmpty() ? 'Add Routes First' : 'Add Students First' }}
                    </a>
                </div>
            @else
                <form method="post" action="{{ route('suite.transport-boarding.store') }}" class="card-body">
                    @csrf
                    <div class="form-grid" style="grid-template-columns:1fr">
                        <label>Route *
                            <select name="transport_id" required>
                                @foreach($routes as $r)
                                    <option value="{{ $r->id }}" @selected((int) old('transport_id', $transportId) === (int) $r->id)>
                                        {{ $r->name }} ({{ $r->vehicle }})
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <label>Student *
                            <select name="student_id" required>
                                @foreach($students as $s)
                                    <option value="{{ $s->id }}" @selected((int) old('student_id') === (int) $s->id)>
                                        {{ $s->name }}{{ !empty($s->admission) ? ' (' . $s->admission . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <label>Direction *
                            <select name="direction">
                                @foreach(['Pickup', 'Drop'] as $dir)
                                    <option value="{{ $dir }}" @selected(old('direction') === $dir)>{{ $dir }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Date *
                            <input type="date" name="boarding_date" required value="{{ old('boarding_date', now()->toDateString()) }}">
                        </label>
                    </div>
                    <button type="submit" class="button btn-orange" style="width:100%">Record Boarding</button>
                </form>
            @endif
        </section>
    @endif
</div>

<style>
.tb-kpi-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px}
.tb-kpi-label{font-weight:700;letter-spacing:.04em}
.tb-kpi-value{font-size:20px;margin-top:4px;display:block}
.tb-cards-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px}
.tb-dir-card{text-decoration:none;transition:border-color .15s ease,transform .15s ease}
.tb-dir-card:hover{border-color:#0284c7;transform:translateY(-1px)}
.tb-dir-card.is-selected{border-color:#0284c7;box-shadow:0 0 0 2px color-mix(in srgb,#0284c7 20%,transparent)}
.tb-filter-label{display:block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--muted);margin-bottom:4px}
.tb-input{width:100%;border:1px solid var(--line);border-radius:7px;padding:7px 10px;background:var(--panel);color:var(--ink);font:inherit}
@media(max-width:1024px){.tb-kpi-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
@endsection
