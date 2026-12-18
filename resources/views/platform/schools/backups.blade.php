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
        <div><h2><x-erp-icon name="database" style="color:#0ea5e9"/> Off-site Copies (Cloudflare R2 / Backblaze B2)</h2></div>
        <span class="badge cyan">Local + Off-site Ready</span>
    </header>
    <div class="card-body">
        <p style="margin-bottom:12px;color:var(--muted)">
            Creating a backup exports all scoped records (classes, students, staff, attendance, timetable, exams, results, fees, library, transport, notices) into a portable JSON snapshot stored under <code>storage/app/backups/school_backups/school_{{ $school->id }}/</code>.
        </p>
        <div style="padding:12px;border:1px solid var(--line);border-radius:8px;background:#f8fafc;font-size:12px">
            <strong>Total-disaster / manual recovery:</strong> Download any snapshot below and store it off-site. To restore on a new server, drop the file into <code>storage/app/backups/school_backups/school_{{ $school->id }}/</code>.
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
