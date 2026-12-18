@extends('erp.layout')
@section('title', 'Import Hub & ERP Switch')
@section('content')
<div class="page-heading">
    <div><h1>Import Hub &amp; ERP Switch</h1><p>Bulk import students, staff, or classes via CSV with Dry-Run preview and one-click batch undo.</p></div>
</div>

<div class="grid-sidebar">
    <section class="card">
        <header class="card-header"><div><h2>Bulk CSV Import</h2></div></header>
        <form method="post" action="{{ route('suite.import-hub.run') }}" class="card-body">
            @csrf
            <div class="form-grid" style="grid-template-columns:1fr 1fr">
                <label>School *
                    <select name="school_id" required>
                        @foreach($schools as $s)<option value="{{ $s->id }}" @selected(($draft['school_id'] ?? '') == $s->id)>{{ $s->name }}</option>@endforeach
                    </select>
                </label>
                <label>Data Module *
                    <select name="module">
                        <option value="students" @selected(($draft['module'] ?? '') === 'students')>Students (name, admission, guardian, phone)</option>
                        <option value="staff" @selected(($draft['module'] ?? '') === 'staff')>Staff (name, email, position)</option>
                        <option value="classes" @selected(($draft['module'] ?? '') === 'classes')>Classes (name, year)</option>
                    </select>
                </label>
                <label style="grid-column:1/-1">CSV Rows *
                    <textarea name="csv_data" rows="6" required placeholder="name,admission,guardian,phone&#10;Riya Verma,IMP-001,Suresh Verma,9876543210">{{ $draft['csv_data'] ?? '' }}</textarea>
                </label>
            </div>
            <div class="row-actions">
                <button type="submit" formaction="{{ route('suite.import-hub.dry-run') }}" class="button secondary">Dry Run Preview</button>
                <button type="submit" class="button btn-orange">Confirm &amp; Run Import</button>
            </div>
        </form>

        @if(!empty($dryRun))
            <div class="card-body" style="border-top:1px solid var(--line);background:#f8fafc">
                <strong style="display:block;margin-bottom:8px">Dry Run Preview ({{ count($dryRun) }} rows)</strong>
                <div class="table-wrap">
                    <table><thead><tr><th>#</th><th>Parsed Columns</th><th>Validation</th></tr></thead><tbody>
                        @foreach($dryRun as $idx => $row)
                            <tr><td>{{ $idx + 1 }}</td><td>{{ implode(' | ', $row['cols']) }}</td><td><span class="badge {{ $row['valid'] ? 'green' : 'rose' }}">{{ $row['valid'] ? 'Ready' : 'Invalid' }}</span></td></tr>
                        @endforeach
                    </tbody></table>
                </div>
            </div>
        @endif
    </section>

    <section class="card">
        <header class="card-header"><div><h2>Import History &amp; Undo</h2></div></header>
        <div class="table-wrap">
            <table><thead><tr><th>Batch</th><th>School</th><th>Module</th><th>Rows</th><th>Action</th></tr></thead><tbody>
                @forelse($batches as $b)
                    <tr>
                        <td>#{{ $b->id }}</td>
                        <td>{{ $b->school_name }}</td>
                        <td><span class="badge cyan">{{ $b->module }}</span></td>
                        <td><strong>{{ $b->rows_count }}</strong></td>
                        <td>
                            @if($b->undone_at)
                                <span class="badge gray">Undone</span>
                            @else
                                <form method="post" action="{{ route('suite.import-hub.undo', $b->id) }}">@csrf
                                    <button type="submit" class="danger-link">Undo Import</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">No import batches yet.</td></tr>
                @endforelse
            </tbody></table>
        </div>
    </section>
</div>
@endsection
