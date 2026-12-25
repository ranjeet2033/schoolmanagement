@extends('erp.layout')
@section('title', 'Import Hub & ERP Switch')
@section('content')
@php
    $activeSchoolId = old('school_id', $draft['school_id'] ?? ($schools->first()->id ?? ''));
    $activeModule = old('module', $draft['module'] ?? ($allowedModules[0] ?? 'students'));
    $activeCsv = old('csv_data', $draft['csv_data'] ?? '');
    $activeBatches = $batches->whereNull('undone_at')->count();
    $totalRowsImported = (int) $batches->whereNull('undone_at')->sum('rows_count');
@endphp
<div class="page-heading">
    <div>
        <h1>Import Hub &amp; ERP Switch</h1>
        <p>Bulk import students, staff, or classes via CSV with Dry-Run preview and one-click batch undo.</p>
    </div>
    <div class="heading-actions" style="gap:8px">
        @if(auth()->user()->hasPermission('module.students'))
            <a href="{{ route('erp.index', 'students') }}" class="button secondary">Students</a>
        @endif
        @if(auth()->user()->hasPermission('module.staff'))
            <a href="{{ route('erp.index', 'staff') }}" class="button secondary">Staff</a>
        @endif
        @if(auth()->user()->hasPermission('module.classes'))
            <a href="{{ route('erp.index', 'classes') }}" class="button secondary">Classes</a>
        @endif
        @if(\App\Support\ImportUndoAuth::canAccessUndoCenter(auth()->user()))
            <a href="{{ route('suite.undo-center') }}" class="button secondary"><x-erp-icon name="history"/> Undo Center</a>
        @endif
    </div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:12px;margin-bottom:16px">
    <div class="card card-body" style="border-left:4px solid #4f46e5;padding:12px 16px">
        <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--muted)">Allowed Modules</div>
        <div style="font-size:22px;font-weight:800;color:#4f46e5;margin-top:2px">{{ count($allowedModules ?? []) }}</div>
    </div>
    <div class="card card-body" style="border-left:4px solid #0891b2;padding:12px 16px">
        <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--muted)">Total Batches</div>
        <div style="font-size:22px;font-weight:800;color:#0891b2;margin-top:2px">{{ number_format($batches->count()) }}</div>
    </div>
    <div class="card card-body" style="border-left:4px solid #16a34a;padding:12px 16px">
        <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--muted)">Active Batches</div>
        <div style="font-size:22px;font-weight:800;color:#16a34a;margin-top:2px">{{ number_format($activeBatches) }}</div>
    </div>
    <div class="card card-body" style="border-left:4px solid #d97706;padding:12px 16px">
        <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--muted)">Active Imported Rows</div>
        <div style="font-size:22px;font-weight:800;color:#d97706;margin-top:2px">{{ number_format($totalRowsImported) }}</div>
    </div>
</div>

<div class="grid-sidebar">
    <section class="card">
        <header class="card-header" style="gap:8px;flex-wrap:wrap">
            <div><h2>Bulk CSV Import</h2></div>
            <div class="row-actions" style="gap:6px">
                <button type="button" class="button secondary" style="min-height:32px;font-size:12px" onclick="loadSampleCsv()">Load Sample CSV</button>
                <button type="button" class="button secondary" style="min-height:32px;font-size:12px" onclick="downloadSampleCsv()">Download Template</button>
            </div>
        </header>
        <form method="post" action="{{ route('suite.import-hub.run') }}" class="card-body">
            @csrf
            <div class="form-grid" style="grid-template-columns:1fr 1fr">
                <label>School *
                    <select name="school_id" required>
                        @foreach($schools as $s)<option value="{{ $s->id }}" @selected((string) $activeSchoolId === (string) $s->id)>{{ $s->name }}</option>@endforeach
                    </select>
                </label>
                <label>Data Module *
                    <select name="module" id="import-module-select" required onchange="updateImportHint()">
                        @if(in_array('students', $allowedModules ?? [], true))
                            <option value="students" @selected($activeModule === 'students')>Students (name, admission, guardian, phone)</option>
                        @endif
                        @if(in_array('staff', $allowedModules ?? [], true))
                            <option value="staff" @selected($activeModule === 'staff')>Staff (name, email, position)</option>
                        @endif
                        @if(in_array('classes', $allowedModules ?? [], true))
                            <option value="classes" @selected($activeModule === 'classes')>Classes (name, year)</option>
                        @endif
                    </select>
                    <small id="import-header-hint" style="display:block;color:var(--muted);margin-top:4px;font-size:11px"></small>
                </label>
                <label style="grid-column:1/-1">Upload CSV File (optional)
                    <input type="file" accept=".csv,text/csv" onchange="readCsvFile(this)" style="padding:7px">
                </label>
                <label style="grid-column:1/-1">CSV Rows *
                    <textarea name="csv_data" id="import-csv-textarea" rows="6" required placeholder="name,admission,guardian,phone&#10;Riya Verma,IMP-001,Suresh Verma,9876543210">{{ $activeCsv }}</textarea>
                </label>
            </div>
            <div class="row-actions" style="gap:8px;flex-wrap:wrap">
                <button type="submit" formaction="{{ route('suite.import-hub.dry-run') }}" class="button secondary">Dry Run Preview</button>
                <button type="submit" class="button btn-orange">Confirm &amp; Run Import</button>
                <button type="button" class="button secondary" onclick="document.getElementById('import-csv-textarea').value='';">Clear</button>
            </div>
        </form>

        @if(isset($dryRun) || !empty($dryRunHeaderError))
            @php
                $dryReady = collect($dryRun ?? [])->where('valid', true)->count();
                $dryInvalid = collect($dryRun ?? [])->where('valid', false)->count();
            @endphp
            <div class="card-body" style="border-top:1px solid var(--line);background:#f8fafc">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:8px">
                    <strong>Dry Run Preview ({{ count($dryRun ?? []) }} rows)</strong>
                    @if(!empty($dryRun))
                        <div style="display:flex;gap:6px">
                            <span class="badge green">Ready: {{ $dryReady }}</span>
                            @if($dryInvalid > 0)<span class="badge rose">Invalid: {{ $dryInvalid }}</span>@endif
                        </div>
                    @endif
                </div>
                @if(!empty($dryRunHeaderError))
                    <div class="badge rose" style="display:block;margin-bottom:10px;padding:8px 12px">{{ $dryRunHeaderError }}</div>
                @endif
                @if(!empty($dryRun))
                <div class="table-wrap">
                    <table><thead><tr><th>Row</th><th>Parsed Columns</th><th>Validation</th></tr></thead><tbody>
                        @foreach($dryRun as $row)
                            <tr>
                                <td>Row {{ $row['row_number'] }}</td>
                                <td>{{ implode(' | ', $row['cols']) }}</td>
                                <td>
                                    <span class="badge {{ $row['valid'] ? 'green' : 'rose' }}">{{ $row['valid'] ? 'Ready' : 'Invalid' }}</span>
                                    @if(!empty($row['errors']))
                                        <small style="display:block;color:#dc2626;margin-top:4px">{{ implode(' ', $row['errors']) }}</small>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody></table>
                </div>
                @endif
            </div>
        @endif
    </section>

    <section class="card">
        <header class="card-header">
            <div><h2>Import History &amp; Undo</h2></div>
            <span class="badge" style="background:#eef2ff;color:#4f46e5">{{ number_format($batches->count()) }} batches</span>
        </header>
        <x-erp-datatable-toolbar table-id="import-batches-table" placeholder="Search batches..." />
        <div class="table-wrap">
            <table id="import-batches-table"><thead><tr><th>Batch</th><th>School</th><th>Module</th><th>Rows</th><th>Created</th><th>Action</th></tr></thead><tbody>
                @forelse($batches as $b)
                    <tr>
                        <td>#{{ $b->id }}</td>
                        <td>{{ $b->school_name }}</td>
                        <td><span class="badge cyan">{{ $b->module }}</span></td>
                        <td><strong>{{ $b->rows_count }}</strong></td>
                        <td style="font-size:11.5px;color:var(--muted);white-space:nowrap">
                            {{ $b->created_by ?? 'System' }}
                            @if(!empty($b->created_at))
                                <small style="display:block">{{ \Illuminate\Support\Carbon::parse($b->created_at)->format('d M Y, H:i') }}</small>
                            @endif
                        </td>
                        <td>
                            @if($b->undone_at)
                                <span class="badge gray">Undone</span>
                            @elseif(\App\Support\ImportUndoAuth::canAccessModule(auth()->user(), (string) $b->module, (int) $b->school_id))
                                <form method="post" action="{{ route('suite.import-hub.undo', $b->id) }}" onsubmit="return confirm('Undo batch #{{ $b->id }} ({{ $b->rows_count }} {{ $b->module }} records)?')">@csrf
                                    <button type="submit" class="danger-link">Undo Import</button>
                                </form>
                            @else
                                <span class="badge gray">Restricted</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">No import batches yet.</td></tr>
                @endforelse
            </tbody></table>
        </div>
    </section>
</div>
<script>
var importSamples = {
    students: "name,admission,guardian,phone\nRiya Verma,IMP-101,Suresh Verma,9876543210\nKabir Mehta,IMP-102,Anil Mehta,9876543211",
    staff: "name,email,position\nNeha Kapoor,neha.kapoor@school.test,Teacher\nRajesh Singh,rajesh.singh@school.test,Support",
    classes: "name,year\nClass 11 - Science,2026-27\nClass 12 - Commerce,2026-27"
};
var importHints = {
    students: "Expected exact header: name,admission,guardian,phone (or name,admission)",
    staff: "Expected exact header: name,email,position (or name,email)",
    classes: "Expected exact header: name,year (or name)"
};
function updateImportHint() {
    var mod = document.getElementById('import-module-select')?.value || 'students';
    var el = document.getElementById('import-header-hint');
    if (el) el.textContent = importHints[mod] || '';
}
function loadSampleCsv() {
    var mod = document.getElementById('import-module-select')?.value || 'students';
    var ta = document.getElementById('import-csv-textarea');
    if (ta) ta.value = importSamples[mod] || importSamples.students;
}
function downloadSampleCsv() {
    var mod = document.getElementById('import-module-select')?.value || 'students';
    var csv = importSamples[mod] || importSamples.students;
    var blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = mod + '-template.csv';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
}
updateImportHint();
function readCsvFile(input) {
    var file = input.files && input.files[0];
    if (!file) return;
    var reader = new FileReader();
    reader.onload = function (e) {
        var ta = document.getElementById('import-csv-textarea');
        if (ta && typeof e.target.result === 'string') {
            ta.value = e.target.result;
        }
    };
    reader.readAsText(file);
}
</script>
@endsection
