@extends('erp.layout')
@section('title', 'Backups · '.$school->name)
@section('content')
<div class="page-heading">
    <div>
        <h1>Manage Backups: {{ $school->name }}</h1>
        <p>Scoped tenant database snapshots &amp; disaster recovery</p>
    </div>
    <div class="heading-actions">
        <form method="post" action="{{ route('platform.schools.backups.create', $school->id) }}">@csrf
            <button type="submit" class="button primary"><x-erp-icon name="plus"/> Create Backup Now</button>
        </form>
        <a class="button secondary" href="{{ route('platform.schools') }}">← Back to Schools</a>
    </div>
</div>

<section class="card" style="margin-bottom:16px">
    <header class="card-header">
        <div><h2><x-erp-icon name="database" style="color:#0ea5e9"/> Scoped Snapshot Coverage &amp; Recovery Contract</h2></div>
        <span class="badge cyan">Local Storage Only</span>
    </header>
    <div class="card-body" style="display:grid;gap:12px">
        <p style="margin:0;color:var(--muted)">
            Each snapshot exports the school metadata and <strong>{{ count($includedTables) }} core school tables</strong> with a SHA-256 manifest checksum under <code>backups/school_backups/school_{{ $school->id }}/</code> on the <code>local</code> disk. Snapshots are <strong>not</strong> automatically replicated off-site.
        </p>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:12px;font-size:12.5px">
            <div style="padding:12px;border:1px solid var(--line);border-radius:8px;background:#f8fafc">
                <strong style="display:block;margin-bottom:6px;color:#0f766e">Included Tables (Verified Round-Trip)</strong>
                <div><code>{{ implode('</code>, <code>', $includedTables) }}</code></div>
            </div>
            <div style="padding:12px;border:1px solid #fecaca;border-radius:8px;background:#fef2f2">
                <strong style="display:block;margin-bottom:6px;color:#991b1b">Unsupported / Excluded Data (Not Backed Up)</strong>
                <ul style="margin:0;padding-left:18px;display:grid;gap:3px;color:#7f1d1d">
                    @foreach($excludedData as $excluded)
                        <li>{{ $excluded }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
        <div style="padding:12px;border:1px solid var(--line);border-radius:8px;background:#f8fafc;font-size:12.5px">
            <strong style="display:block;margin-bottom:6px">Tested Recovery Instructions &amp; Manual Steps</strong>
            <div style="margin-bottom:8px">
                Run: <code>{{ $recoveryContract['restore_command'] }}</code>
            </div>
            <ol style="margin:0;padding-left:18px;display:grid;gap:3px;color:var(--muted)">
                @foreach($recoveryContract['manual_steps_required'] as $step)
                    <li>{{ $step }}</li>
                @endforeach
            </ol>
        </div>
    </div>
</section>

<section class="card">
    <header class="card-header">
        <div><h2>Available Backups</h2></div>
    </header>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>File Name</th>
                    <th>Size</th>
                    <th>Created By</th>
                    <th>Created On</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($backups as $backup)
                    <tr>
                        <td><strong>{{ $backup->file_name }}</strong></td>
                        <td>{{ number_format($backup->size_bytes / 1024, 2) }} KB</td>
                        <td>{{ $backup->created_by }}</td>
                        <td>{{ \Illuminate\Support\Carbon::parse($backup->created_at)->format('d M, Y h:i A') }}</td>
                        <td class="row-actions">
                            <a class="button secondary" style="min-height:30px;padding:4px 10px;font-size:12px" href="{{ route('platform.schools.backups.download', [$school->id, $backup->id]) }}"><x-erp-icon name="download" style="width:14px;height:14px"/> Download</a>
                            <form method="post" action="{{ route('platform.schools.backups.delete', [$school->id, $backup->id]) }}" onsubmit="return confirm('Delete this backup?')">@csrf @method('DELETE')
                                <button type="submit" class="danger-link">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">No backups created yet for this school. Click <strong>Create Backup Now</strong> above to generate one.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
