@extends('erp.layout')
@section('title', 'Hostel Room Allocation')
@section('content')
@php
    $u = auth()->user();
    $canWrite = $u && $u->hasPermission('records.write');
    $exportParams = array_filter([
        'hostel_id' => $hostelId,
        'status' => $status,
        'q' => $search,
        'export' => 'csv',
    ], fn ($v) => $v !== null && $v !== '');
@endphp

<div class="page-heading">
    <div>
        <h1>Hostel Room Allocation</h1>
        <p>Assign students to hostel rooms, track bed occupancy, and vacate beds cleanly.</p>
    </div>
    <div class="heading-actions">
        <a href="{{ route('suite.hostel-allocations', $exportParams) }}" class="button secondary">Export CSV</a>
        <a href="{{ route('erp.index', 'hostels') }}" class="button secondary">&larr; Hostel Rooms</a>
    </div>
</div>

@if(session('status'))
    <div class="flash ok" style="margin-bottom:14px">{{ session('status') }}</div>
@endif
@if($errors->any())
    <div class="flash err" style="margin-bottom:14px">{{ $errors->first() }}</div>
@endif

<section class="ha-kpi-grid" style="margin-bottom:16px">
    <div class="card card-body">
        <small class="ha-kpi-label" style="color:#0284c7">HOSTEL ROOMS</small>
        <strong class="ha-kpi-value">{{ number_format($summary['total_hostels']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="ha-kpi-label" style="color:#7c3aed">TOTAL BEDS</small>
        <strong class="ha-kpi-value" style="color:#7c3aed">{{ number_format($summary['total_beds']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="ha-kpi-label" style="color:#d97706">OCCUPIED BEDS</small>
        <strong class="ha-kpi-value" style="color:#d97706">{{ number_format($summary['occupied_beds']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="ha-kpi-label" style="color:#059669">AVAILABLE BEDS</small>
        <strong class="ha-kpi-value" style="color:#059669">{{ number_format($summary['available_beds']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="ha-kpi-label" style="color:#0891b2">ACTIVE RESIDENTS</small>
        <strong class="ha-kpi-value" style="color:#0891b2">{{ number_format($summary['active_residents']) }}</strong>
    </div>
</section>

@if($hostels->isNotEmpty())
<section class="ha-cards-grid" style="margin-bottom:16px">
    @foreach($hostels as $h)
        @php
            $isSelected = $hostelId === (int) $h->id;
            $pct = $h->capacity > 0 ? min(100, (int) round(($h->occupied / $h->capacity) * 100)) : 0;
        @endphp
        <a href="{{ route('suite.hostel-allocations', $isSelected ? [] : ['hostel_id' => $h->id]) }}"
           class="card card-body ha-dir-card {{ $isSelected ? 'is-selected' : '' }}">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px">
                <div>
                    <strong style="font-size:14px;display:block;color:var(--ink)">{{ $h->name }}</strong>
                    <small style="color:var(--muted)">{{ $h->room_type ?: 'Dormitory' }}{{ !empty($h->warden) ? ' · ' . $h->warden : '' }}</small>
                </div>
                <span class="badge {{ $h->occupied >= $h->capacity ? 'rose' : 'green' }}">{{ $h->occupied }}/{{ $h->capacity }}</span>
            </div>
            <div style="height:5px;background:var(--line);border-radius:999px;overflow:hidden;margin-top:10px">
                <div style="height:100%;width:{{ $pct }}%;background:{{ $pct >= 100 ? '#dc2626' : '#059669' }}"></div>
            </div>
        </a>
    @endforeach
</section>
@endif

<section class="card card-body" style="margin-bottom:16px">
    <form method="get" action="{{ route('suite.hostel-allocations') }}" style="display:flex;flex-wrap:wrap;gap:10px;align-items:end">
        <label style="flex:1.2;min-width:170px">
            <span class="ha-filter-label">Hostel &amp; Room</span>
            <select name="hostel_id" class="ha-input">
                <option value="">All Hostels</option>
                @foreach($hostels as $h)
                    <option value="{{ $h->id }}" @selected($hostelId === (int) $h->id)>{{ $h->name }}</option>
                @endforeach
            </select>
        </label>
        <label style="min-width:135px">
            <span class="ha-filter-label">Status</span>
            <select name="status" class="ha-input">
                <option value="">All Statuses</option>
                @foreach(['Active', 'Vacated'] as $st)
                    <option value="{{ $st }}" @selected($status === $st)>{{ $st }}</option>
                @endforeach
            </select>
        </label>
        <label style="flex:1.4;min-width:180px">
            <span class="ha-filter-label">Search</span>
            <input type="text" name="q" value="{{ $search }}" placeholder="Student, admission, bed #, hostel..." class="ha-input">
        </label>
        <div style="display:flex;gap:8px">
            <button type="submit" class="button btn-cyan">Filter</button>
            @if($hostelId || $status !== '' || $search !== '')
                <a href="{{ route('suite.hostel-allocations') }}" class="button secondary">Reset</a>
            @endif
        </div>
    </form>
</section>

<div class="{{ $canWrite ? 'grid-sidebar' : '' }}">
    <section class="card">
        <header class="card-header">
            <div>
                <h2>Bed Allocations</h2>
                <small style="color:var(--muted)">Showing {{ $allocations->count() }} {{ \Illuminate\Support\Str::plural('allocation', $allocations->count()) }}</small>
            </div>
        </header>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Hostel &amp; Room</th>
                        <th>Student</th>
                        <th>Bed #</th>
                        <th>Allocated</th>
                        <th>Status</th>
                        @if($canWrite)
                            <th>Action</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($allocations as $a)
                        <tr>
                            <td>
                                <strong>{{ $a->hostel_name }}</strong>
                                @if(!empty($a->room_type))
                                    <div style="font-size:11px;color:var(--muted)">{{ $a->room_type }}</div>
                                @endif
                            </td>
                            <td>
                                <strong>{{ $a->student_name }}</strong>
                                @if(!empty($a->student_admission))
                                    <div style="font-size:11px;color:var(--muted)">{{ $a->student_admission }}</div>
                                @endif
                            </td>
                            <td><code>{{ $a->bed_number }}</code></td>
                            <td>{{ $a->allocated_at }}</td>
                            <td>
                                <span class="badge {{ $a->status === 'Active' ? 'green' : 'amber' }}">{{ $a->status }}</span>
                            </td>
                            @if($canWrite)
                                <td>
                                    <div class="row-actions" style="gap:6px">
                                        @if($a->status === 'Active')
                                            <form method="post" action="{{ route('suite.hostel-allocations.vacate', $a->id) }}">
                                                @csrf
                                                <button type="submit" class="button secondary" style="min-height:28px;padding:3px 9px;font-size:11px">Vacate</button>
                                            </form>
                                        @endif
                                        <form method="post" action="{{ route('suite.hostel-allocations.destroy', $a->id) }}" onsubmit="return confirm('Delete this hostel allocation record?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="button danger" style="min-height:28px;padding:3px 9px;font-size:11px">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canWrite ? 6 : 5 }}" class="empty">No hostel allocations matched your criteria.</td>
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
                    <h2>Allocate Bed</h2>
                    <small style="color:var(--muted)">Enforces bed &amp; room capacity</small>
                </div>
            </header>
            @if($hostels->isEmpty() || $students->isEmpty())
                <div class="card-body" style="text-align:center;padding:24px 16px">
                    <p style="color:var(--muted);margin:0 0 12px">
                        {{ $hostels->isEmpty() ? 'No hostel rooms configured yet.' : 'No active students found.' }}
                    </p>
                    <a href="{{ route('erp.index', $hostels->isEmpty() ? 'hostels' : 'students') }}" class="button btn-cyan">
                        {{ $hostels->isEmpty() ? 'Add Hostel Rooms First' : 'Add Students First' }}
                    </a>
                </div>
            @else
                <form method="post" action="{{ route('suite.hostel-allocations.store') }}" class="card-body">
                    @csrf
                    <div class="form-grid" style="grid-template-columns:1fr">
                        <label>Hostel Room *
                            <select name="hostel_id" required>
                                @foreach($hostels as $h)
                                    <option value="{{ $h->id }}" @selected((int) old('hostel_id', $hostelId) === (int) $h->id)>
                                        {{ $h->name }} ({{ $h->occupied }}/{{ $h->capacity }})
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
                        <label>Bed Number *
                            <input type="text" name="bed_number" required value="{{ old('bed_number') }}" placeholder="e.g. B-104">
                        </label>
                    </div>
                    <button type="submit" class="button btn-cyan" style="width:100%">Allocate Bed</button>
                </form>
            @endif
        </section>
    @endif
</div>

<style>
.ha-kpi-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px}
.ha-kpi-label{font-weight:700;letter-spacing:.04em}
.ha-kpi-value{font-size:20px;margin-top:4px;display:block}
.ha-cards-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px}
.ha-dir-card{text-decoration:none;transition:border-color .15s ease,transform .15s ease}
.ha-dir-card:hover{border-color:#0284c7;transform:translateY(-1px)}
.ha-dir-card.is-selected{border-color:#0284c7;box-shadow:0 0 0 2px color-mix(in srgb,#0284c7 20%,transparent)}
.ha-filter-label{display:block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--muted);margin-bottom:4px}
.ha-input{width:100%;border:1px solid var(--line);border-radius:7px;padding:7px 10px;background:var(--panel);color:var(--ink);font:inherit}
@media(max-width:1024px){.ha-kpi-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
@endsection
