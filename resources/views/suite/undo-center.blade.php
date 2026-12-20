@extends('erp.layout')
@section('title', 'Undo Center')
@section('content')
<div class="page-heading">
    <div><h1>Undo Center</h1><p>Rollback settings changes and restore students from the Recycle Bin.</p></div>
</div>

<div class="{{ ($canRollbackSettings && $canRestoreStudents) ? 'grid-2' : '' }}">
    @if($canRollbackSettings)
    <section class="card">
        <header class="card-header"><div><h2>Settings Change History</h2></div></header>
        <div class="table-wrap">
            <table><thead><tr><th>Setting</th><th>Old Value</th><th>New Value</th><th>By</th><th>Action</th></tr></thead><tbody>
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
                                <form method="post" action="{{ route('suite.undo-center.setting', $h->id) }}">@csrf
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
        <header class="card-header"><div><h2>Student Recycle Bin</h2></div></header>
        <div class="table-wrap">
            <table><thead><tr><th>Admission</th><th>Name</th><th>Action</th></tr></thead><tbody>
                @forelse($deletedStudents as $ds)
                    <tr>
                        <td>{{ $ds->admission }}</td>
                        <td><strong>{{ $ds->name }}</strong></td>
                        <td>
                            <form method="post" action="{{ route('suite.undo-center.restore-student', $ds->id) }}">@csrf
                                <button type="submit" class="button primary" style="min-height:28px;padding:3px 10px;font-size:11px">Restore</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="empty">Recycle Bin is empty.</td></tr>
                @endforelse
            </tbody></table>
        </div>
    </section>
    @endif
</div>
@endsection
