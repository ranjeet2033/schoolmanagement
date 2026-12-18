@extends('erp.layout')
@section('title', 'AI Assistant & Knowledge Base')
@section('content')
<div class="page-heading">
    <div><h1>AI Assistant &amp; Knowledge Base</h1><p>Data-grounded assistant over live school records and FAQ articles.</p></div>
    <div class="heading-actions"><a href="{{ route('erp.index', 'kb_articles') }}" class="button secondary">Manage KB Articles</a></div>
</div>

<section class="card card-body" style="margin-bottom:16px">
    <form method="post" action="{{ route('suite.ai-assistant') }}" style="display:flex;gap:10px;flex-wrap:wrap">
        @csrf
        <input type="text" name="prompt" value="{{ $prompt }}" placeholder="Ask about fees, attendance, students, or staff..." required style="flex:1;min-width:240px;border:1px solid var(--line);border-radius:8px;padding:10px 12px">
        <button type="submit" class="button btn-purple">Ask AI Assistant</button>
    </form>
    @if($answer)
        <div class="flash success" style="margin-top:14px;margin-bottom:0"><strong>AI Response:</strong> {{ $answer }}</div>
    @endif
</section>

<section class="card">
    <header class="card-header"><div><h2>Knowledge Base Articles</h2></div></header>
    <div class="card-body" style="display:grid;gap:10px">
        @forelse($kbArticles as $kb)
            <details class="info-accordion" style="margin:0"><summary>{{ $kb->name }} <span class="badge gray">{{ $kb->category }}</span></summary><div class="info-accordion-body">{{ $kb->answer }}</div></details>
        @empty
            <p class="empty">No Knowledge Base articles published yet.</p>
        @endforelse
    </div>
</section>
@endsection
