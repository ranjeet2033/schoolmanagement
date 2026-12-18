@extends('erp.layout')
@section('title', $school->name)
@section('content')
<main style="max-width:1040px;margin:0 auto;padding:32px 20px">
    <header class="card card-body" style="background:#0f172a;color:#fff;margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
        <div>
            <small style="color:#38bdf8;font-weight:700;text-transform:uppercase">Official School Portal</small>
            <h1 style="color:#fff;margin-top:4px">{{ $school->name }}</h1>
            <p style="color:#cbd5e1">{{ $school->city }} · {{ $school->email }}</p>
        </div>
        <a href="{{ route('login') }}" class="button btn-orange">Portal Sign In →</a>
    </header>

    <div class="grid-sidebar">
        <div style="display:grid;gap:14px">
            @forelse($pages as $p)
                <section class="card card-body">
                    <span class="badge cyan" style="margin-bottom:8px">{{ $p->section_type }}</span>
                    <h2 style="margin-bottom:6px">{{ $p->name }}</h2>
                    <p style="color:var(--muted);white-space:pre-line">{{ $p->body }}</p>
                </section>
            @empty
                <section class="card card-body"><h2>Welcome to {{ $school->name }}</h2><p style="color:var(--muted)">Admissions open for Academic Session 2026–27.</p></section>
            @endforelse
        </div>

        <section class="card" style="align-self:start">
            <header class="card-header"><div><h2>Notice Board</h2></div></header>
            <div class="card-body">
                @forelse($notices as $n)
                    <div style="padding:8px 0;border-bottom:1px solid var(--line)">
                        <strong style="display:block">{{ $n->name }}</strong>
                        <small style="color:var(--muted)">{{ $n->day }}</small>
                    </div>
                @empty
                    <p class="empty">No notices published.</p>
                @endforelse
            </div>
        </section>
    </div>
</main>
@endsection
