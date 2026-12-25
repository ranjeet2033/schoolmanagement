@extends('erp.layout')
@section('title', 'Undo Center')
@section('content')
<div class="page-heading">
    <div>
        <div class="eyebrow">Recovery &amp; Rollback</div>
        <h1>Undo Center</h1>
        <p>Safely rollback platform settings changes and restore students from the Recycle Bin.</p>
    </div>
    <div class="heading-actions" style="gap:8px">
        @if(auth()->user()->hasPermission('module.students'))
            <a href="{{ route('erp.index', 'students') }}" class="button secondary">Students</a>
        @endif
        @if(\App\Support\ImportUndoAuth::canAccessImportHub(auth()->user()))
            <a href="{{ route('suite.import-hub') }}" class="button secondary">Import Hub</a>
        @endif
    </div>
</div>

<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    @if($canRestoreStudents)
        <div class="card card-body"><small style="color:#d97706;font-weight:700">RECYCLE BIN</small><strong style="font-size:20px;color:#d97706;margin-top:4px;display:block">{{ number_format($deletedStudents->count()) }}</strong></div>
    @endif
    @if($canRollbackSettings)
        <div class="card card-body"><small style="color:#4f46e5;font-weight:700">PENDING ROLLBACKS</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($history->whereNull('reverted_at')->count()) }}</strong></div>
        <div class="card card-body"><small style="color:#059669;font-weight:700">REVERTED SETTINGS</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($history->whereNotNull('reverted_at')->count()) }}</strong></div>
    @endif
</div>

<div class="{{ ($canRollbackSettings && $canRestoreStudents) ? 'grid-2' : '' }}">
    @if($canRollbackSettings)
    <section class="card">
        <header class="card-header">
            <div><h2>Settings Change History</h2></div>
            <span class="badge cyan">{{ number_format($history->count()) }} entries</span>
        </header>
        <x-erp-datatable-toolbar table-id="undo-settings-table" placeholder="Search settings..." />
        <div class="table-wrap">
            <table id="undo-settings-table"><thead><tr><th>Setting</th><th>Old Value</th><th>New Value</th><th>By</th><th>Action</th></tr></thead><tbody>
                @forelse($history as $h)
                    <tr>
                        <td><code>{{ $h->setting_key }}</code></td>
                        <td>{{ Str::limit($h->old_value, 24) }}</td>
                        <td>{{ Str::limit($h->new_value, 24) }}</td>
                        <td>{{ $h->changed_by }}</td>
                        <td>
                            @if($h->reverted_at)
                                <span class="badge gray">Reverted</span>
                            @else
                                <form method="post" action="{{ route('suite.undo-center.setting', $h->id) }}" onsubmit="return confirm('Revert setting {{ $h->setting_key }} to previous value?')">@csrf
                                    <button type="submit" class="button secondary" style="min-height:28px;padding:3px 8px;font-size:11px">Undo</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">No settings changes logged yet.</td></tr>
                @endforelse
            </tbody></table>
        </div>
    </section>
    @endif

    @if($canRestoreStudents)
    <section class="card">
        <header class="card-header">
            <div><h2>Student Recycle Bin</h2></div>
            <span class="badge amber">{{ number_format($deletedStudents->count()) }} deleted</span>
        </header>
        <x-erp-datatable-toolbar table-id="undo-students-table" placeholder="Search deleted students..." />
        <div class="table-wrap">
            <table id="undo-students-table"><thead><tr><th>Admission</th><th>Name</th><th>School</th><th>Deleted</th><th>Action</th></tr></thead><tbody>
                @forelse($deletedStudents as $ds)
                    <tr>
                        <td><code>{{ $ds->admission }}</code></td>
                        <td><strong>{{ $ds->name }}</strong></td>
                        <td>{{ $ds->school_name ?? '—' }}</td>
                        <td style="font-size:11.5px;color:var(--muted);white-space:nowrap">{{ $ds->deleted_at ? \Illuminate\Support\Carbon::parse($ds->deleted_at)->format('d M Y') : '—' }}</td>
                        <td>
                            <form method="post" action="{{ route('suite.undo-center.restore-student', $ds->id) }}" onsubmit="return confirm('Restore {{ $ds->name }} ({{ $ds->admission }}) from Recycle Bin?')">@csrf
                                <button type="submit" class="button primary" style="min-height:28px;padding:3px 10px;font-size:11px">Restore</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Recycle Bin is empty.</td></tr>
                @endforelse
            </tbody></table>
        </div>
    </section>
    @endif
</div>
@endsection
