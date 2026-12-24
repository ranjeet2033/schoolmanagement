@extends('erp.layout')
@section('title', 'ID Cards Generator')
@section('content')
<div class="page-heading">
    <div><h1>ID Cards Generator</h1><p>Printable Student &amp; Staff smart ID cards.</p></div>
    <div class="heading-actions no-print">
        <a href="{{ route('suite.id-cards', ['type' => 'students']) }}" class="button {{ $type === 'students' ? 'btn-cyan' : 'secondary' }}">Students</a>
        @if(auth()->user()->hasPermission('module.staff'))
            <a href="{{ route('suite.id-cards', ['type' => 'staff']) }}" class="button {{ $type === 'staff' ? 'btn-cyan' : 'secondary' }}">Staff</a>
        @endif
        <button type="button" class="button btn-orange" onclick="window.print()">Print Cards</button>
    </div>
</div>

<div class="grid-3">
    @forelse($records as $rec)
        @php $sch = $schools[$rec->school_id] ?? null; @endphp
        <article class="card" style="border-top:5px solid #0284c7;padding:16px;text-align:center">
            <strong style="display:block;font-size:12px;color:#0284c7;text-transform:uppercase">{{ $sch->name ?? 'Multi School ERP' }}</strong>
            <div class="avatar" style="width:54px;height:54px;margin:12px auto;font-size:18px">{{ mb_strtoupper(mb_substr($rec->name, 0, 2)) }}</div>
            <strong style="display:block;font-size:15px">{{ $rec->name }}</strong>
            <small style="display:block;color:var(--muted);margin:4px 0 10px">
                {{ $type === 'staff' ? ($rec->position ?? 'Staff') : ('Adm: '.($rec->admission ?? $rec->id)) }}
            </small>
            <div style="border:1px dashed var(--line);border-radius:6px;padding:6px;font-size:10px;color:var(--muted)">
                ID #{{ $rec->id }} · Verified Smart Pass
            </div>
        </article>
    @empty
        <p class="card empty">No records found.</p>
    @endforelse
</div>
@endsection
