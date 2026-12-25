@extends('erp.layout')
@section('title', 'AI Assistant & Knowledge Base')
@section('content')
@php
    $u = auth()->user();
    $quickPrompts = array_values(array_filter([
        $u->hasPermission('module.fees') ? ['Fee Collection & Dues', 'How much fees collected and pending due?'] : null,
        $u->hasPermission('module.attendance') ? ["Today's Attendance", 'How many students are present today?'] : null,
        ($u->hasPermission('module.students') || $u->hasPermission('module.staff')) ? ['Students & Staff', 'Show total students and staff count'] : null,
        $u->hasPermission('module.exams') ? ['Upcoming Exams', 'Show upcoming exams count'] : null,
        ($u->hasPermission('module.library') || $u->hasPermission('module.transport')) ? ['Library & Transport', 'Show library books and transport routes'] : null,
        ['Campus Snapshot', 'Give me a campus snapshot'],
    ]));
@endphp

<div class="page-heading">
    <div>
        <div class="eyebrow">Data-Grounded Helpdesk</div>
        <h1>AI Assistant &amp; Knowledge Base</h1>
        <p>Ask live questions over {{ $stats['scope'] ?? 'your school' }} records or browse published FAQs.</p>
    </div>
    <div class="heading-actions">
        @if($u->hasPermission('module.kb_articles'))
            <a href="{{ route('erp.index', 'kb_articles') }}" class="button secondary">Manage KB Articles</a>
        @endif
        <a href="{{ route('suite.navigator') }}" class="button secondary">ERP Navigator</a>
    </div>
</div>

<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr));margin-bottom:16px">
    @if(($stats['students'] ?? null) !== null)
        <div class="card card-body"><small style="color:var(--muted);font-weight:700">ACTIVE STUDENTS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($stats['students']) }}</strong></div>
    @endif
    @if(($stats['staff'] ?? null) !== null)
        <div class="card card-body"><small style="color:#4f46e5;font-weight:700">STAFF MEMBERS</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($stats['staff']) }}</strong></div>
    @endif
    @if(($stats['paid_fees'] ?? null) !== null)
        <div class="card card-body"><small style="color:#059669;font-weight:700">FEES COLLECTED</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">₹{{ number_format($stats['paid_fees'], 2) }}</strong></div>
    @endif
    @if(($stats['present_today'] ?? null) !== null)
        <div class="card card-body"><small style="color:#0891b2;font-weight:700">PRESENT TODAY</small><strong style="font-size:20px;color:#0891b2;margin-top:4px;display:block">{{ number_format($stats['present_today']) }}</strong></div>
    @endif
    <div class="card card-body"><small style="color:#d97706;font-weight:700">PUBLISHED FAQS</small><strong style="font-size:20px;color:#d97706;margin-top:4px;display:block">{{ number_format($stats['faqs'] ?? 0) }}</strong></div>
</div>

<section class="card card-body" style="margin-bottom:16px">
    <form method="post" action="{{ route('suite.ai-assistant') }}" id="ai-prompt-form" style="display:flex;gap:10px;flex-wrap:wrap">
        @csrf
        <input type="text" id="ai-prompt-input" name="prompt" value="{{ $prompt }}" placeholder="Ask about fees, attendance, exams, students, staff, or FAQs..." required style="flex:1;min-width:240px;border:1px solid var(--line);border-radius:8px;padding:10px 12px">
        <button type="submit" class="button btn-purple">Ask AI Assistant</button>
    </form>

    <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:10px">
        @foreach($quickPrompts as [$chipLabel, $chipText])
            <button type="button" class="button secondary" style="min-height:28px;padding:3px 10px;font-size:12px"
                onclick="document.getElementById('ai-prompt-input').value=@js($chipText);document.getElementById('ai-prompt-form').submit();">
                {{ $chipLabel }}
            </button>
        @endforeach
    </div>

    @if($answer)
        <div class="flash success" style="margin-top:14px;margin-bottom:0"><strong>AI Response:</strong> {{ $answer }}</div>
    @endif
</section>

<section class="card">
    <header class="card-header" style="gap:12px;flex-wrap:wrap">
        <div><h2>Knowledge Base Articles</h2></div>
        @if($kbArticles->isNotEmpty())
            <input type="search" id="kb-filter-input" placeholder="Filter FAQs..." aria-label="Filter FAQs" style="width:220px;min-height:32px;padding:4px 10px;border:1px solid var(--line);border-radius:7px">
        @endif
    </header>
    <div class="card-body" style="display:grid;gap:10px" id="kb-faq-list">
        @forelse($kbArticles as $kb)
            @php $kbTone = match ($kb->category) { 'Fees' => 'green', 'Admissions' => 'blue', 'Exams' => 'amber', 'Transport' => 'cyan', default => 'gray' }; @endphp
            <details class="info-accordion kb-faq-item" data-kb-text="{{ strtolower($kb->name.' '.$kb->category.' '.$kb->answer) }}" style="margin:0">
                <summary>{{ $kb->name }} <span class="badge {{ $kbTone }}">{{ $kb->category }}</span></summary>
                <div class="info-accordion-body">{{ $kb->answer }}</div>
            </details>
        @empty
            <p class="empty">No Knowledge Base articles published yet.</p>
        @endforelse
    </div>
</section>

<script>
document.getElementById('kb-filter-input')?.addEventListener('input', function () {
    const q = this.value.trim().toLowerCase();
    document.querySelectorAll('.kb-faq-item').forEach(el => {
        el.hidden = q !== '' && !el.dataset.kbText.includes(q);
    });
});
</script>
@endsection
