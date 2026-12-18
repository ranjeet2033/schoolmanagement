@extends('erp.layout')
@section('title', $event->title.' · RSVP')
@section('content')
<main style="min-height:100vh;display:grid;place-items:center;padding:24px;background:var(--canvas)">
    <section class="card" style="width:min(100%,480px)">
        <header class="card-header" style="background:#0284c7;color:#fff">
            <div><h2 style="color:#fff">{{ $event->title }}</h2><p style="color:#e0f2fe">{{ $school->name ?? 'Alumni' }} · {{ $event->event_date }} · {{ $event->venue }}</p></div>
        </header>
        <div class="card-body">
            @if(session('status')) <div class="flash success">{{ session('status') }}</div> @endif
            <form method="post" action="{{ route('public.rsvp.submit', $event->slug) }}">
                @csrf
                <div class="form-grid" style="grid-template-columns:1fr">
                    <label>Full Name *<input type="text" name="name" required></label>
                    <label>Email *<input type="email" name="email" required></label>
                    <label>Graduation Year *<input type="text" name="graduation_year" required placeholder="e.g. 2018"></label>
                </div>
                <button type="submit" class="button btn-orange" style="width:100%">Confirm RSVP (No Login Needed)</button>
            </form>
        </div>
    </section>
</main>
@endsection
