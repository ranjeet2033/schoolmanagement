@extends('erp.layout')
@section('title', 'Lab Management Desk')
@section('content')
@php
    $u = auth()->user();
    $canWrite = $u && $u->hasPermission('records.write');
    $exportParams = array_filter([
        'lab_id' => $labId,
        'log_type' => $logType,
        'status' => $status,
        'q' => $search,
        'export' => 'csv',
    ], fn ($v) => $v !== null && $v !== '');
@endphp

<div class="page-heading">
    <div>
        <h1>Lab Issue Desk &amp; Practical Register</h1>
        <p>Track science &amp; computer practicals, apparatus issue/return, and lab safety incidents.</p>
    </div>
    <div class="heading-actions">
        <a href="{{ route('suite.lab-desk', $exportParams) }}" class="button secondary">Export CSV</a>
        @if($u && $u->hasPermission('module.inventory_items'))
            <a href="{{ route('erp.index', 'inventory_items') }}" class="button secondary">Inventory</a>
        @endif
        @if($u && $u->hasPermission('module.assets'))
            <a href="{{ route('erp.index', 'assets') }}" class="button secondary">Assets</a>
        @endif
        <a href="{{ route('erp.index', 'labs') }}" class="button secondary">&larr; Manage Labs</a>
    </div>
</div>

@if(session('status'))
    <div class="flash ok" style="margin-bottom:14px">{{ session('status') }}</div>
@endif
@if($errors->any())
    <div class="flash err" style="margin-bottom:14px">{{ $errors->first() }}</div>
@endif

<section class="lab-kpi-grid" style="margin-bottom:16px">
    <div class="card card-body">
        <small class="lab-kpi-label" style="color:#0284c7">ACTIVE LABS</small>
        <strong class="lab-kpi-value">{{ number_format($summary['total_labs']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="lab-kpi-label" style="color:#d97706">APPARATUS ISSUED</small>
        <strong class="lab-kpi-value" style="color:#d97706">{{ number_format($summary['issued_active']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="lab-kpi-label" style="color:#dc2626">OPEN INCIDENTS</small>
        <strong class="lab-kpi-value" style="color:#dc2626">{{ number_format($summary['open_incidents']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="lab-kpi-label" style="color:#059669">PRACTICALS (MONTH)</small>
        <strong class="lab-kpi-value" style="color:#059669">{{ number_format($summary['practicals_month']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="lab-kpi-label" style="color:#7c3aed">TOTAL LOGS</small>
        <strong class="lab-kpi-value" style="color:#7c3aed">{{ number_format($summary['total_logs']) }}</strong>
    </div>
</section>

@if($labs->isNotEmpty())
<section class="lab-cards-grid" style="margin-bottom:16px">
    @foreach($labs as $lb)
        @php $isSelected = $labId === (int) $lb->id; @endphp
        <a href="{{ route('suite.lab-desk', $isSelected ? [] : ['lab_id' => $lb->id]) }}"
           class="card card-body lab-dir-card {{ $isSelected ? 'is-selected' : '' }}">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px">
                <div>
                    <strong style="font-size:14px;display:block;color:var(--ink)">{{ $lb->name }}</strong>
                    <small style="color:var(--muted)">{{ $lb->lab_type ?: 'Laboratory' }}{{ !empty($lb->benches) ? ' · ' . $lb->benches . ' benches' : '' }}</small>
                </div>
                @if($lb->open_count > 0)
                    <span class="badge amber">{{ $lb->open_count }} active</span>
                @else
                    @php $lbBadge = in_array((string) ($lb->status ?? ''), ['Maintenance', 'Inactive', 'Closed'], true) ? 'amber' : 'green'; @endphp
                    <span class="badge {{ $lbBadge }}">{{ $lb->status ?: 'Operational' }}</span>
                @endif
            </div>
            @if(!empty($lb->in_charge))
                <div style="margin-top:8px;font-size:11px;color:var(--muted)">In-charge: <strong>{{ $lb->in_charge }}</strong></div>
            @endif
        </a>
    @endforeach
</section>
@endif

<section class="card card-body" style="margin-bottom:16px">
    <form method="get" action="{{ route('suite.lab-desk') }}" style="display:flex;flex-wrap:wrap;gap:10px;align-items:end">
        <label style="flex:1;min-width:160px">
            <span class="lab-filter-label">Lab</span>
            <select name="lab_id" class="lab-input">
                <option value="">All Labs</option>
                @foreach($labs as $lb)
                    <option value="{{ $lb->id }}" @selected($labId === (int) $lb->id)>{{ $lb->name }}</option>
                @endforeach
            </select>
        </label>
        <label style="min-width:150px">
            <span class="lab-filter-label">Log Type</span>
            <select name="log_type" class="lab-input">
                <option value="">All Types</option>
                @foreach(['Practical', 'Apparatus Issue', 'Incident'] as $t)
                    <option value="{{ $t }}" @selected($logType === $t)>{{ $t }}</option>
                @endforeach
            </select>
        </label>
        <label style="min-width:140px">
            <span class="lab-filter-label">Status</span>
            <select name="status" class="lab-input">
                <option value="">All Statuses</option>
                @foreach(['Issued', 'Open', 'Completed', 'Returned', 'Resolved'] as $st)
                    <option value="{{ $st }}" @selected($status === $st)>{{ $st }}</option>
                @endforeach
            </select>
        </label>
        <label style="flex:1.4;min-width:180px">
            <span class="lab-filter-label">Search</span>
            <input type="text" name="q" value="{{ $search }}" placeholder="Title, apparatus, person..." class="lab-input">
        </label>
        <div style="display:flex;gap:8px">
            <button type="submit" class="button btn-cyan">Filter</button>
            @if($labId || $logType !== '' || $status !== '' || $search !== '')
                <a href="{{ route('suite.lab-desk') }}" class="button secondary">Reset</a>
            @endif
        </div>
    </form>
</section>

<div class="{{ $canWrite ? 'grid-sidebar' : '' }}">
    <section class="card">
        <header class="card-header">
            <div>
                <h2>Lab Activity Log</h2>
                <small style="color:var(--muted)">Showing {{ $logs->count() }} {{ \Illuminate\Support\Str::plural('entry', $logs->count()) }}</small>
            </div>
        </header>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Lab</th>
                        <th>Type</th>
                        <th>Title / Apparatus</th>
                        <th>Person</th>
                        <th>Date</th>
                        <th>Status</th>
                        @if($canWrite)
                            <th>Action</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $l)
                        @php
                            $typeClass = $l->log_type === 'Incident' ? 'rose' : ($l->log_type === 'Apparatus Issue' ? 'amber' : 'cyan');
                            $isPending = in_array($l->status, ['Issued', 'Open'], true);
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $l->lab_name }}</strong>
                                @if(!empty($l->lab_type))
                                    <div style="font-size:11px;color:var(--muted)">{{ $l->lab_type }}</div>
                                @endif
                            </td>
                            <td><span class="badge {{ $typeClass }}">{{ $l->log_type }}</span></td>
                            <td><strong>{{ $l->title }}</strong></td>
                            <td>{{ $l->person_name }}</td>
                            <td>{{ $l->log_date }}</td>
                            <td><span class="status {{ strtolower($l->status) }}">{{ $l->status }}</span></td>
                            @if($canWrite)
                                <td>
                                    <div class="row-actions" style="gap:6px">
                                        @if($isPending)
                                            <form method="post" action="{{ route('suite.lab-desk.return', $l->id) }}">
                                                @csrf
                                                <button type="submit" class="button primary" style="min-height:28px;padding:3px 9px;font-size:11px">
                                                    {{ ($l->log_type === 'Incident' || $l->status === 'Open') ? 'Mark Resolved' : 'Mark Returned' }}
                                                </button>
                                            </form>
                                        @endif
                                        <form method="post" action="{{ route('suite.lab-desk.destroy', $l->id) }}" onsubmit="return confirm('Delete this lab log entry?')">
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
                            <td colspan="{{ $canWrite ? 7 : 6 }}" class="empty">No lab logs matched your criteria.</td>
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
                    <h2>Log Practical / Issue</h2>
                    <small style="color:var(--muted)">Record practicals, apparatus issues, or incidents</small>
                </div>
            </header>
            @if($labs->isEmpty())
                <div class="card-body" style="text-align:center;padding:24px 16px">
                    <p style="color:var(--muted);margin:0 0 12px">No laboratories configured for this school yet.</p>
                    <a href="{{ route('erp.index', 'labs') }}" class="button btn-cyan">Add Lab First</a>
                </div>
            @else
                <form method="post" action="{{ route('suite.lab-desk.store') }}" class="card-body">
                    @csrf
                    <div class="form-grid" style="grid-template-columns:1fr">
                        <label>Lab *
                            <select name="lab_id" required>
                                @foreach($labs as $lb)
                                    <option value="{{ $lb->id }}" @selected((int) old('lab_id', $labId) === (int) $lb->id)>
                                        {{ $lb->name }}{{ !empty($lb->status) && !in_array($lb->status, ['Active', 'Operational'], true) ? ' (' . $lb->status . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <label>Type *
                            <select name="log_type">
                                @foreach(['Practical', 'Apparatus Issue', 'Incident'] as $lt)
                                    <option value="{{ $lt }}" @selected(old('log_type') === $lt)>{{ $lt }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Title / Apparatus *
                            <input type="text" name="title" required value="{{ old('title') }}" placeholder="e.g. Microscope #4 or Titration">
                        </label>
                        <label>Student / Teacher *
                            <input type="text" name="person_name" required value="{{ old('person_name') }}" placeholder="e.g. Riya Sen">
                        </label>
                        <label>Date *
                            <input type="date" name="log_date" required value="{{ old('log_date', now()->toDateString()) }}">
                        </label>
                    </div>
                    <button type="submit" class="button btn-orange" style="width:100%">Save Entry</button>
                </form>
            @endif
        </section>
    @endif
</div>

<style>
.lab-kpi-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px}
.lab-kpi-label{font-weight:700;letter-spacing:.04em}
.lab-kpi-value{font-size:20px;margin-top:4px;display:block}
.lab-cards-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px}
.lab-dir-card{text-decoration:none;transition:border-color .15s ease,transform .15s ease}
.lab-dir-card:hover{border-color:#0284c7;transform:translateY(-1px)}
.lab-dir-card.is-selected{border-color:#0284c7;box-shadow:0 0 0 2px color-mix(in srgb,#0284c7 20%,transparent)}
.lab-filter-label{display:block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--muted);margin-bottom:4px}
.lab-input{width:100%;border:1px solid var(--line);border-radius:7px;padding:7px 10px;background:var(--panel);color:var(--ink);font:inherit}
@media(max-width:1024px){.lab-kpi-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
@endsection
