@extends('erp.layout')
@section('title', 'Ready Templates')
@section('content')
<div class="page-heading">
    <div>
        <h1>Ready Templates</h1>
        <p>Platform-wide certificate, ID card &amp; document catalog</p>
    </div>
    <div class="heading-actions">
        <a href="{{ route('platform.templates.create') }}" class="button secondary"><x-erp-icon name="plus"/> Add New Template</a>
        <a href="{{ route('platform.templates.designer') }}" class="button btn-purple"><x-erp-icon name="edit"/> Canvas Designer</a>
    </div>
</div>

<section class="card card-body" style="margin-bottom:16px">
    <form method="get" action="{{ route('platform.templates') }}" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
        <label class="hub-search" style="max-width:420px;flex:1">
            <x-erp-icon name="search"/><input type="search" name="q" value="{{ request('q') }}" placeholder="Search by name...">
        </label>
        @if($activeCat)<input type="hidden" name="category" value="{{ $activeCat }}">@endif
        <button type="submit" class="button btn-cyan">Search</button>
    </form>

    <div class="cat-pills">
        <a class="cat-pill {{ !$activeCat ? 'active' : '' }}" href="{{ route('platform.templates') }}">All <span style="opacity:.75">{{ $totalCount }}</span></a>
        @foreach($categories as $cat => $cnt)
            <a class="cat-pill {{ $activeCat === $cat ? 'active' : '' }}" href="{{ route('platform.templates', ['category' => $cat, 'q' => request('q')]) }}">{{ $cat }} <span style="opacity:.75">{{ $cnt }}</span></a>
        @endforeach
    </div>

    <div class="tpl-grid">
        @forelse($templates as $tpl)
            <article class="tpl-card">
                <div class="tpl-thumb" style="position:relative">
                    @if(!empty($tpl->thumbnail_path))
                        <img src="{{ $tpl->thumbnail_path }}" alt="{{ $tpl->title }}" style="width:100%;height:100%;object-fit:cover;border-radius:8px">
                    @else
                        <div class="tpl-mock" style="border-top:4px solid {{ $tpl->accent_color ?? '#0ea5e9' }}">
                            <div style="display:flex;justify-content:space-between;align-items:center">
                                <span style="font-size:9px;font-weight:800;color:{{ $tpl->accent_color ?? '#0ea5e9' }};text-transform:uppercase">YOUR SCHOOL NAME</span>
                                <span style="width:14px;height:14px;border-radius:50%;background:{{ $tpl->accent_color ?? '#0ea5e9' }};opacity:.25"></span>
                            </div>
                            <div style="text-align:center;margin:6px 0">
                                <strong style="font-size:11px;display:block">{{ $tpl->title }}</strong>
                                <small style="font-size:9px;color:var(--muted)">{{ $tpl->preview_text }}</small>
                            </div>
                            <div style="display:flex;justify-content:space-between;border-top:1px dashed #cbd5e1;padding-top:4px;font-size:8px;color:var(--muted)">
                                <span>QR Verified</span>
                                <span>Principal Sign</span>
                            </div>
                        </div>
                    @endif
                </div>
                <div class="tpl-meta">
                    <strong style="font-size:12px">{{ $tpl->title }}</strong>
                    <div class="tpl-foot">
                        <span class="badge gray" style="font-size:10px">{{ $tpl->category }}</span>
                        <span style="color:var(--muted);display:flex;align-items:center;gap:8px">
                            <a href="{{ !empty($tpl->design_json) ? route('platform.templates.designer', ['id' => $tpl->id]) : route('platform.templates.edit', $tpl->id) }}" title="Edit template" style="color:#0284c7"><x-erp-icon name="edit" style="width:14px;height:14px"/></a>
                            @if($tpl->is_locked)
                                <x-erp-icon name="lock" style="width:13px;height:13px"/>
                            @else
                                <form method="post" action="{{ route('platform.templates.delete', $tpl->id) }}" onsubmit="return confirm('Delete this template?')" style="display:inline">@csrf @method('DELETE')
                                    <button type="submit" title="Delete" style="background:none;border:0;padding:0;color:#dc2626"><x-erp-icon name="trash" style="width:13px;height:13px"/></button>
                                </form>
                            @endif
                        </span>
                    </div>
                </div>
            </article>
        @empty
            <p class="empty">No matching templates.</p>
        @endforelse
    </div>

    <div class="pagination" style="padding:14px 0 0">{{ $templates->links() }}</div>
</section>
@endsection
