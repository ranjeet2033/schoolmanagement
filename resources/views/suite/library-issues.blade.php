@extends('erp.layout')
@section('title', 'Library Issue & Return')
@section('content')
<div class="page-heading">
    <div><h1>Library Book Issue &amp; Return</h1><p>Track issued books, ISBN/barcodes, due dates, and returns.</p></div>
    <div class="heading-actions"><a href="{{ route('erp.index', 'library') }}" class="button secondary">← Book Catalog</a></div>
</div>

<div class="grid-sidebar">
    <section class="card">
        <header class="card-header"><div><h2>Issued Books</h2></div></header>
        <div class="table-wrap">
            <table><thead><tr><th>Book</th><th>Student</th><th>ISBN</th><th>Issued</th><th>Due</th><th>Status</th><th>Action</th></tr></thead><tbody>
                @forelse($issues as $i)
                    <tr>
                        <td><strong>{{ $i->book_title }}</strong></td>
                        <td>{{ $i->student_name }}</td>
                        <td><code>{{ $i->isbn ?: '—' }}</code></td>
                        <td>{{ $i->issued_at }}</td>
                        <td>{{ $i->due_at }}</td>
                        <td><span class="badge {{ $i->returned_at ? 'green' : 'amber' }}">{{ $i->returned_at ? 'Returned' : 'Issued' }}</span></td>
                        <td>
                            @if(!$i->returned_at && auth()->user()->hasPermission('records.write'))
                                <form method="post" action="{{ route('suite.library-issues.return', $i->id) }}">@csrf
                                    <button type="submit" class="button primary" style="min-height:28px;padding:3px 9px;font-size:11px">Return</button>
                                </form>
                            @elseif(!$i->returned_at)
                                <span style="color:var(--muted);font-size:11px">Issued</span>
                            @else ✓ @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">No books issued yet.</td></tr>
                @endforelse
            </tbody></table>
        </div>
    </section>

    @if(auth()->user()->hasPermission('records.write'))
    <section class="card" style="align-self:start">
        <header class="card-header"><div><h2>Issue Book</h2></div></header>
        <form method="post" action="{{ route('suite.library-issues.store') }}" class="card-body">
            @csrf
            <div class="form-grid" style="grid-template-columns:1fr">
                <label>Book *<select name="library_id" required>@foreach($books as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></label>
                <label>Student *<select name="student_id" required>@foreach($students as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></label>
                <label>ISBN / Barcode<input type="text" name="isbn" placeholder="978-..."></label>
                <label>Due Date *<input type="date" name="due_at" required value="{{ now()->addDays(14)->toDateString() }}"></label>
            </div>
            <button type="submit" class="button btn-cyan" style="width:100%">Issue Book</button>
        </form>
    </section>
    @endif
</div>
@endsection
