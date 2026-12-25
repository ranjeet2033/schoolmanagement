@extends('erp.layout')
@section('title', 'Library Issue & Return')
@section('content')
@php
    $u = auth()->user();
    $canWrite = $u && $u->hasPermission('records.write');
    $exportParams = array_filter([
        'library_id' => $libraryId,
        'status' => $status,
        'q' => $search,
        'export' => 'csv',
    ], fn ($v) => $v !== null && $v !== '');
@endphp

<div class="page-heading">
    <div>
        <h1>Library Book Issue &amp; Return</h1>
        <p>Track issued books, copy availability, ISBN/barcodes, overdue dates, and returns.</p>
    </div>
    <div class="heading-actions">
        <a href="{{ route('suite.library-issues', $exportParams) }}" class="button secondary">Export CSV</a>
        <a href="{{ route('erp.index', 'library') }}" class="button secondary">&larr; Book Catalog</a>
    </div>
</div>

@if(session('status'))
    <div class="flash ok" style="margin-bottom:14px">{{ session('status') }}</div>
@endif
@if($errors->any())
    <div class="flash err" style="margin-bottom:14px">{{ $errors->first() }}</div>
@endif

<section class="lib-kpi-grid" style="margin-bottom:16px">
    <div class="card card-body">
        <small class="lib-kpi-label" style="color:#0284c7">BOOK TITLES</small>
        <strong class="lib-kpi-value">{{ number_format($summary['total_titles']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="lib-kpi-label" style="color:#059669">AVAILABLE COPIES</small>
        <strong class="lib-kpi-value" style="color:#059669">{{ number_format($summary['available_copies']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="lib-kpi-label" style="color:#d97706">CURRENTLY ISSUED</small>
        <strong class="lib-kpi-value" style="color:#d97706">{{ number_format($summary['currently_issued']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="lib-kpi-label" style="color:#dc2626">OVERDUE</small>
        <strong class="lib-kpi-value" style="color:#dc2626">{{ number_format($summary['overdue']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="lib-kpi-label" style="color:#7c3aed">RETURNED</small>
        <strong class="lib-kpi-value" style="color:#7c3aed">{{ number_format($summary['returned']) }}</strong>
    </div>
</section>

<section class="card card-body" style="margin-bottom:16px">
    <form method="get" action="{{ route('suite.library-issues') }}" style="display:flex;flex-wrap:wrap;gap:10px;align-items:end">
        <label style="flex:1.2;min-width:170px">
            <span class="lib-filter-label">Book Title</span>
            <select name="library_id" class="lib-input">
                <option value="">All Books</option>
                @foreach($books as $b)
                    <option value="{{ $b->id }}" @selected($libraryId === (int) $b->id)>{{ $b->name }}</option>
                @endforeach
            </select>
        </label>
        <label style="min-width:140px">
            <span class="lib-filter-label">Status</span>
            <select name="status" class="lib-input">
                <option value="">All Statuses</option>
                @foreach(['Issued', 'Overdue', 'Returned'] as $st)
                    <option value="{{ $st }}" @selected($status === $st)>{{ $st }}</option>
                @endforeach
            </select>
        </label>
        <label style="flex:1.4;min-width:180px">
            <span class="lib-filter-label">Search</span>
            <input type="text" name="q" value="{{ $search }}" placeholder="Book, student, admission, ISBN..." class="lib-input">
        </label>
        <div style="display:flex;gap:8px">
            <button type="submit" class="button btn-cyan">Filter</button>
            @if($libraryId || $status !== '' || $search !== '')
                <a href="{{ route('suite.library-issues') }}" class="button secondary">Reset</a>
            @endif
        </div>
    </form>
</section>

<div class="{{ $canWrite ? 'grid-sidebar' : '' }}">
    <section class="card">
        <header class="card-header">
            <div>
                <h2>Issued Books</h2>
                <small style="color:var(--muted)">Showing {{ $issues->count() }} {{ \Illuminate\Support\Str::plural('record', $issues->count()) }}</small>
            </div>
        </header>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Book</th>
                        <th>Student</th>
                        <th>ISBN</th>
                        <th>Issued</th>
                        <th>Due</th>
                        <th>Status</th>
                        @if($canWrite)
                            <th>Action</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($issues as $i)
                        @php
                            $isOverdue = !$i->returned_at && $i->due_at < $today;
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $i->book_title }}</strong>
                                @if(!empty($i->book_author))
                                    <div style="font-size:11px;color:var(--muted)">{{ $i->book_author }}</div>
                                @endif
                            </td>
                            <td>
                                <strong>{{ $i->student_name }}</strong>
                                @if(!empty($i->student_admission))
                                    <div style="font-size:11px;color:var(--muted)">{{ $i->student_admission }}</div>
                                @endif
                            </td>
                            <td><code>{{ $i->isbn ?: '—' }}</code></td>
                            <td>{{ $i->issued_at }}</td>
                            <td style="{{ $isOverdue ? 'color:#dc2626;font-weight:700' : '' }}">{{ $i->due_at }}</td>
                            <td>
                                @if($i->returned_at)
                                    <span class="badge green">Returned</span>
                                @elseif($isOverdue)
                                    <span class="badge rose">Overdue</span>
                                @else
                                    <span class="badge amber">Issued</span>
                                @endif
                            </td>
                            @if($canWrite)
                                <td>
                                    <div class="row-actions" style="gap:6px">
                                        @if(!$i->returned_at)
                                            <form method="post" action="{{ route('suite.library-issues.return', $i->id) }}">
                                                @csrf
                                                <button type="submit" class="button primary" style="min-height:28px;padding:3px 9px;font-size:11px">Return</button>
                                            </form>
                                        @endif
                                        <form method="post" action="{{ route('suite.library-issues.destroy', $i->id) }}" onsubmit="return confirm('Delete this library issue record?')">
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
                            <td colspan="{{ $canWrite ? 7 : 6 }}" class="empty">No library book issues matched your criteria.</td>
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
                    <h2>Issue Book</h2>
                    <small style="color:var(--muted)">Checks live copy availability</small>
                </div>
            </header>
            @if($books->isEmpty() || $students->isEmpty())
                <div class="card-body" style="text-align:center;padding:24px 16px">
                    <p style="color:var(--muted);margin:0 0 12px">
                        {{ $books->isEmpty() ? 'No books in the catalog yet.' : 'No active students found.' }}
                    </p>
                    <a href="{{ route('erp.index', $books->isEmpty() ? 'library' : 'students') }}" class="button btn-cyan">
                        {{ $books->isEmpty() ? 'Add Books First' : 'Add Students First' }}
                    </a>
                </div>
            @else
                <form method="post" action="{{ route('suite.library-issues.store') }}" class="card-body">
                    @csrf
                    <div class="form-grid" style="grid-template-columns:1fr">
                        <label>Book *
                            <select name="library_id" required>
                                @foreach($books as $b)
                                    <option value="{{ $b->id }}" @selected((int) old('library_id', $libraryId) === (int) $b->id)>
                                        {{ $b->name }} ({{ $b->available_copies }}/{{ $b->copies }} avail)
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
                        <label>ISBN / Barcode
                            <input type="text" name="isbn" value="{{ old('isbn') }}" placeholder="978-...">
                        </label>
                        <label>Due Date *
                            <input type="date" name="due_at" required value="{{ old('due_at', now()->addDays(14)->toDateString()) }}">
                        </label>
                    </div>
                    <button type="submit" class="button btn-cyan" style="width:100%">Issue Book</button>
                </form>
            @endif
        </section>
    @endif
</div>

<style>
.lib-kpi-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px}
.lib-kpi-label{font-weight:700;letter-spacing:.04em}
.lib-kpi-value{font-size:20px;margin-top:4px;display:block}
.lib-filter-label{display:block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--muted);margin-bottom:4px}
.lib-input{width:100%;border:1px solid var(--line);border-radius:7px;padding:7px 10px;background:var(--panel);color:var(--ink);font:inherit}
@media(max-width:1024px){.lib-kpi-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
@endsection
