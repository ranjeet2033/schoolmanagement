@extends('erp.layout')
@section('title', 'Superadmin Team')
@section('content')
<div class="page-heading">
    <div><h1>Superadmin Team <small style="font-size:14px;color:var(--muted);font-weight:500">{{ $counts['all'] }} total</small></h1></div>
    <div class="heading-actions">
        <button type="button" class="button btn-cyan" data-modal-open="team-guide-modal"><x-erp-icon name="support"/> Quick Guide</button>
        <button type="button" class="button btn-orange" data-modal-open="add-member-modal"><x-erp-icon name="plus"/> Add Team Member</button>
    </div>
</div>

@if($incompleteAccounts->isNotEmpty())
<section class="card" style="margin-bottom:16px;border:1.5px solid #f59e0b">
    <header class="card-header" style="min-height:50px;background:#fffbeb">
        <div style="display:flex;align-items:center;gap:8px">
            <span class="badge amber">NEEDS SCHOOL ASSIGNMENT</span>
            <h2 style="margin:0;font-size:14.5px">{{ $incompleteAccounts->count() }} Incomplete School-Role {{ Str::plural('Account', $incompleteAccounts->count()) }}</h2>
        </div>
        <small style="color:#92400e">School-scoped accounts without a valid school branch are blocked until assigned.</small>
    </header>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Assign School Branch</th></tr></thead>
            <tbody>
                @foreach($incompleteAccounts as $inc)
                    <tr>
                        <td><strong>{{ $inc->name }}</strong></td>
                        <td>{{ $inc->email }}</td>
                        <td><span class="badge rose">{{ $inc->role }}</span></td>
                        <td>
                            <form method="post" action="{{ route('platform.team.role', $inc->id) }}" class="row-actions" style="gap:8px">
                                @csrf @method('PUT')
                                <input type="hidden" name="role" value="{{ $inc->role }}">
                                <select name="school_id" required style="min-height:34px;max-width:240px">
                                    <option value="">Select school...</option>
                                    @foreach($schools as $sch)
                                        <option value="{{ $sch->id }}">{{ $sch->name }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="button primary" style="min-height:34px;padding:4px 12px;font-size:12px">Assign School</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endif

<section class="card">
    <div class="tabs-bar">
        @foreach(['all' => 'All', 'root' => 'Root', 'group' => 'Group Admin'] as $k => $lbl)
            <a class="tab-link {{ $tab === $k ? 'active' : '' }}" href="{{ route('platform.team', array_filter(['tab' => $k, 'q' => request('q')])) }}">
                {{ $lbl }} <span class="tab-count">{{ $counts[$k] }}</span>
            </a>
        @endforeach
    </div>

    <form method="get" action="{{ route('platform.team') }}" class="record-filters" style="justify-content:space-between">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <label class="hub-search" style="max-width:none;flex:1;min-width:220px">
            <x-erp-icon name="search"/><input type="search" name="q" value="{{ request('q') }}" placeholder="Search name or email...">
        </label>
        <div class="row-actions">
            <select name="sort"><option value="latest">Sort: Latest</option><option value="name" @selected(request('sort') === 'name')>Name</option></select>
            <button type="submit" class="button btn-cyan">Search</button>
        </div>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Schools</th><th>Created</th><th>Actions</th></tr>
            </thead>
            <tbody>
                @forelse($members as $member)
                    @php
                        $isRoot = in_array($member->role ?? 'Super Admin', ['Super Admin', 'Root'], true);
                        $mScope = $roleScopes[$member->role] ?? ($isRoot ? 'platform' : 'school');
                        $schoolName = $member->school_id ? ($schoolMap[$member->school_id] ?? null) : null;
                    @endphp
                    <tr>
                        <td><strong>#{{ $member->id }}</strong></td>
                        <td>
                            <strong>{{ $member->name }}</strong>
                            @if(auth()->id() === $member->id)<span class="badge cyan" style="margin-left:6px">You</span>@endif
                        </td>
                        <td>{{ $member->email }}</td>
                        <td><span class="badge {{ $isRoot ? 'green' : ($mScope === 'platform' ? 'violet' : 'amber') }}">{{ $isRoot ? 'Root' : $member->role }}</span></td>
                        <td>
                            @if($mScope === 'platform')
                                <small style="color:var(--muted)">{{ $schoolName ? "Global · {$schoolName}" : 'Global Access' }}</small>
                            @elseif($schoolName)
                                <span class="badge blue">{{ $schoolName }}</span>
                            @else
                                <span class="badge rose">Unassigned (Blocked)</span>
                            @endif
                        </td>
                        <td>{{ $member->created_at ? \Illuminate\Support\Carbon::parse($member->created_at)->format('d M Y') : 'N/A' }}</td>
                        <td>
                            <div class="dropdown" data-dropdown>
                                <button type="button" class="button btn-cyan" style="padding:6px 12px;min-height:32px;font-size:12px" data-dropdown-toggle>Manage ▾</button>
                                <div class="dropdown-menu" data-dropdown-menu hidden style="min-width:250px">
                                    @if(auth()->id() !== $member->id)
                                        <form method="post" action="{{ route('platform.team.role', $member->id) }}" style="padding:8px;display:grid;gap:8px">
                                            @csrf @method('PUT')
                                            <label style="display:grid;gap:4px;font-size:11px;font-weight:700;color:var(--muted)">Role
                                                <select name="role" style="font-size:12px;padding:5px 8px;min-height:34px">
                                                    @foreach($roles as $r)
                                                        <option value="{{ $r->name }}" @selected($member->role === $r->name)>{{ $r->name }} ({{ ucfirst($r->scope) }})</option>
                                                    @endforeach
                                                </select>
                                            </label>
                                            <label style="display:grid;gap:4px;font-size:11px;font-weight:700;color:var(--muted)">School Branch
                                                <select name="school_id" style="font-size:12px;padding:5px 8px;min-height:34px">
                                                    <option value="">Platform / None</option>
                                                    @foreach($schools as $sch)
                                                        <option value="{{ $sch->id }}" @selected((int) $member->school_id === (int) $sch->id)>{{ $sch->name }}</option>
                                                    @endforeach
                                                </select>
                                            </label>
                                            <button type="submit" class="button primary" style="min-height:32px;font-size:12px">Save Role &amp; School</button>
                                        </form>
                                        <div class="dropdown-sep"></div>
                                        <form method="post" action="{{ route('platform.team.delete', $member->id) }}" onsubmit="return confirm('Remove team member?')">@csrf @method('DELETE')
                                            <button type="submit" class="dropdown-item danger"><x-erp-icon name="trash" style="width:15px;height:15px"/> Remove Member</button>
                                        </form>
                                    @else
                                        <a class="dropdown-item" href="{{ route('platform.profile') }}"><x-erp-icon name="user" style="width:15px;height:15px"/> My Profile</a>
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">No team members found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<div id="add-member-modal" data-modal hidden style="position:fixed;inset:0;background:rgba(15,23,42,.5);display:grid;place-items:center;z-index:50;padding:16px">
    <section class="card" style="width:min(100%,460px)">
        <header class="card-header"><div><h2>Add Team Member</h2></div><button type="button" class="icon-button" data-modal-close>✕</button></header>
        <form method="post" action="{{ route('platform.team.save') }}" class="card-body">
            @csrf
            <div class="form-grid" style="grid-template-columns:1fr">
                <label>Full Name *<input type="text" name="name" required></label>
                <label>Email *<input type="email" name="email" required></label>
                <label>Role *
                    <select name="role" id="team-add-role" required onchange="syncTeamSchoolReq()">
                        @foreach($roles as $r)
                            <option value="{{ $r->name }}" data-scope="{{ $r->scope }}">{{ $r->name }} ({{ ucfirst($r->scope) }})</option>
                        @endforeach
                    </select>
                </label>
                <label>School Branch <small id="team-school-hint" style="font-weight:400;color:var(--muted)">(optional for platform roles, required for school roles)</small>
                    <select name="school_id" id="team-add-school">
                        <option value="">All / Platform Scope</option>
                        @foreach($schools as $sch)
                            <option value="{{ $sch->id }}">{{ $sch->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Temporary Password *<input type="password" name="password" required minlength="8"></label>
            </div>
            <div class="heading-actions" style="justify-content:flex-end">
                <button type="button" class="button secondary" data-modal-close>Cancel</button>
                <button type="submit" class="button btn-orange">Add Member</button>
            </div>
        </form>
    </section>
</div>

<div id="team-guide-modal" data-modal hidden style="position:fixed;inset:0;background:rgba(15,23,42,.5);display:grid;place-items:center;z-index:50;padding:16px">
    <section class="card" style="width:min(100%,460px)">
        <header class="card-header"><div><h2>Team Roles Quick Guide</h2></div><button type="button" class="icon-button" data-modal-close>✕</button></header>
        <div class="card-body" style="display:grid;gap:10px;font-size:13px">
            <p><strong>Root / Super Admin:</strong> Full global access across all schools, billing, plans, and server settings.</p>
            <p><strong>Group Admin / Support Manager:</strong> Scoped access to assigned school branches and support tickets.</p>
        </div>
    </section>
</div>
<script>
function syncTeamSchoolReq() {
    var r = document.getElementById('team-add-role');
    var s = document.getElementById('team-add-school');
    var h = document.getElementById('team-school-hint');
    if (!r || !s) return;
    var opt = r.options[r.selectedIndex];
    var isSchool = opt && opt.dataset.scope === 'school';
    s.required = isSchool;
    if (h) h.textContent = isSchool ? '(required for school roles)' : '(optional for platform roles)';
}
syncTeamSchoolReq();
</script>
@endsection
