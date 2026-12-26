@extends('erp.layout')
@section('title', $school->name ?? 'School Dashboard')
@section('content')
@php
    $tz = $schoolTz ?? 'Asia/Kolkata';
    $nowLocal = now()->timezone($tz);
    $hour = (int) $nowLocal->format('H');
    $greeting = $hour < 12 ? 'Good Morning' : ($hour < 17 ? 'Good Afternoon' : 'Good Evening');
    $du = auth()->user();
    $isTeacherView = (bool) ($isTeacher ?? false);
    $td = $teacherData ?? [];

    $maxFin = max(1, collect($financialSeries)->max('value'));
    $pts = [];
    foreach ($financialSeries as $idx => $pt) {
        $x = 24 + ($idx * 34);
        $y = 148 - round(($pt['value'] / $maxFin) * 124);
        $pts[] = "{$x},{$y}";
    }
    $finLine = implode(' ', $pts);
    $finArea = "24,148 {$finLine} " . (24 + (max(0, count($financialSeries) - 1) * 34)) . ",148";

    $attPct = $attTotal > 0 ? (int) round(($attPresent / $attTotal) * 100) : 0;
@endphp

<div class="school-hero {{ $isTeacherView ? 'is-teacher' : '' }}" style="margin-bottom:16px">
    <div style="min-width:0">
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:6px">
            <h1 style="font-size:clamp(21px,2.4vw,26px);margin:0;letter-spacing:-.02em">{{ $greeting }}, {{ $du->name }}</h1>
            @if($isTeacherView)
                <span class="badge indigo" style="font-size:9.5px;letter-spacing:.05em">TEACHER WORKSPACE</span>
            @else
                <span class="badge rose" style="font-size:9.5px;letter-spacing:.05em">SCHOOL WORKSPACE</span>
            @endif
        </div>
        <p style="font-size:12.5px;color:var(--muted);margin:0;display:flex;align-items:center;gap:6px;flex-wrap:wrap">
            <x-erp-icon name="school" style="width:14px;height:14px;color:var(--accent)"/>
            <strong style="color:var(--ink);font-weight:650">{{ $school->name ?? 'School Campus' }}</strong>
            <span>·</span>
            <span>{{ $nowLocal->format('g:i A') }}</span>
            <span>·</span>
            <span>{{ $nowLocal->format('l, M j, Y') }}</span>
        </p>
    </div>
    <div class="heading-actions" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
        @if($isTeacherView && $du->hasPermission('module.attendance'))
            <a href="{{ route('erp.index', 'attendance') }}" class="button teacher-cta-btn">
                <x-erp-icon name="check" style="width:14px;height:14px"/> Mark Attendance
            </a>
        @endif
        @if($isTeacherView && $du->hasPermission('module.homework') && $du->hasPermission('records.write'))
            <a href="{{ route('erp.index', ['module' => 'homework', 'new' => 1]) }}" class="button secondary teacher-cta-btn">
                <x-erp-icon name="plus" style="width:14px;height:14px"/> Assign Homework
            </a>
        @endif
        <div class="school-updates-pill">
            <span class="badge amber" style="font-size:9.5px">UPDATES</span>
            <span>{{ $officialNotices->first()->name ?? 'All campus systems online' }}</span>
        </div>
    </div>
</div>

{{-- Role-Filtered KPI Cards --}}
@if($isTeacherView)
    @php
        $teacherKpiCount = (int) $du->hasPermission('module.classes')
            + (int) $du->hasPermission('module.students')
            + (int) $du->hasPermission('module.attendance')
            + (int) $du->hasPermission('module.homework')
            + (int) $du->hasPermission('module.ptm_meetings');
    @endphp
    <section class="school-kpi-row {{ $teacherKpiCount <= 4 ? 'is-compact' : '' }}" aria-label="Teacher metrics">
        @if($du->hasPermission('module.classes'))
        <a class="skpi-card" style="background:linear-gradient(135deg,#312e81,#4f46e5)" href="{{ route('erp.index', 'classes') }}">
            <div class="skpi-top"><span>CLASSES</span><span class="skpi-ico"><x-erp-icon name="layers"/></span></div>
            <strong>{{ number_format($td['classesCount'] ?? 0) }}</strong>
            <span class="skpi-sub">Active this session</span>
        </a>
        @endif
        @if($du->hasPermission('module.students'))
        <a class="skpi-card" style="background:linear-gradient(135deg,#0f172a,#334155)" href="{{ route('erp.index', 'students') }}">
            <div class="skpi-top"><span>STUDENTS</span><span class="skpi-ico"><x-erp-icon name="users"/></span></div>
            <strong>{{ number_format($studentsCount) }}</strong>
            <span class="skpi-sub">Enrolled in school</span>
        </a>
        @endif
        @if($du->hasPermission('module.attendance'))
        <a class="skpi-card" style="background:linear-gradient(135deg,#0f766e,#14b8a6)" href="{{ route('erp.index', 'attendance') }}">
            <div class="skpi-top">
                <span>TODAY'S ATTENDANCE</span>
                @if($attTotal > 0)
                    <span class="skpi-pill">{{ $attPct }}%</span>
                @else
                    <span class="skpi-ico"><x-erp-icon name="check"/></span>
                @endif
            </div>
            <strong style="font-size:{{ $attTotal > 0 ? '22px' : '16px' }}">{{ $attTotal > 0 ? "{$attPresent} / {$attTotal}" : 'Not marked yet' }}</strong>
            <span class="skpi-sub">{{ $attTotal > 0 ? 'Present today' : 'Tap to mark attendance' }}</span>
        </a>
        @endif
        @if($du->hasPermission('module.homework'))
        <a class="skpi-card" style="background:linear-gradient(135deg,#d97706,#f59e0b)" href="{{ route('erp.index', 'homework') }}">
            <div class="skpi-top"><span>ACTIVE HOMEWORK</span><span class="skpi-ico"><x-erp-icon name="book"/></span></div>
            <strong>{{ number_format($td['homeworkActiveCount'] ?? 0) }}</strong>
            <span class="skpi-sub">Assigned &amp; submitted</span>
        </a>
        @endif
        @if($du->hasPermission('module.ptm_meetings'))
        <a class="skpi-card" style="background:linear-gradient(135deg,#be123c,#e11d48)" href="{{ route('erp.index', 'ptm_meetings') }}">
            <div class="skpi-top"><span>UPCOMING PTMS</span><span class="skpi-ico"><x-erp-icon name="calendar"/></span></div>
            <strong>{{ number_format($td['upcomingPtmCount'] ?? 0) }}</strong>
            <span class="skpi-sub">Scheduled meetings</span>
        </a>
        @endif
    </section>
@else
    @php
        $kpiCount = (int) $du->hasPermission('module.students')
            + (int) $du->hasPermission('module.staff')
            + (int) $du->hasPermission('module.attendance')
            + ($du->hasPermission('module.fees') ? 2 : 0)
            + (int) $du->hasPermission('module.accounts_ledger')
            + (int) $du->hasPermission('module.ptm_meetings')
            + (int) ($du->hasPermission('module.classes') || $du->hasPermission('module.students'));
    @endphp
    <section class="school-kpi-row {{ $kpiCount <= 4 ? 'is-compact' : '' }}" aria-label="School metrics">
        @if($du->hasPermission('module.students'))
        <a class="skpi-card" style="background:linear-gradient(135deg,#1e293b,#334155)" href="{{ route('erp.index', 'students') }}">
            <div class="skpi-top"><span>STUDENTS (THIS SESSION)</span><span class="skpi-ico"><x-erp-icon name="users"/></span></div>
            <strong>{{ number_format($studentsCount) }}</strong>
        </a>
        @endif
        @if($du->hasPermission('module.staff'))
        <a class="skpi-card" style="background:linear-gradient(135deg,#0f766e,#14b8a6)" href="{{ route('erp.index', 'staff') }}">
            <div class="skpi-top"><span>TOTAL STAFF</span><span class="skpi-ico"><x-erp-icon name="user"/></span></div>
            <strong>{{ number_format($staffCount) }}</strong>
        </a>
        @endif
        @if($du->hasPermission('module.attendance'))
        <a class="skpi-card" style="background:linear-gradient(135deg,#f59e0b,#fbbf24);color:#1e293b" href="{{ route('erp.index', 'attendance') }}">
            <div class="skpi-top"><span>ATTENDANCE</span><span class="skpi-ico" style="background:rgba(30,41,59,.12)"><x-erp-icon name="check"/></span></div>
            <strong style="font-size:{{ $attTotal > 0 ? '22px' : '15px' }}">{{ $attTotal > 0 ? "{$attPresent} / {$attTotal}" : 'Not marked yet' }}</strong>
        </a>
        @endif
        @if($du->hasPermission('module.fees'))
        <a class="skpi-card" style="background:linear-gradient(135deg,#059669,#10b981)" href="{{ route('suite.fees.workspace') }}">
            <div class="skpi-top"><span>COLLECTED</span><span class="skpi-ico"><x-erp-icon name="wallet"/></span></div>
            <strong>₹{{ number_format($collectedFees, 0) }}</strong>
        </a>
        <a class="skpi-card" style="background:{{ $dueFees > 0 ? 'linear-gradient(135deg,#dc2626,#ef4444)' : 'linear-gradient(135deg,#334155,#475569)' }}" href="{{ route('suite.fees.workspace', ['tab' => $du->hasPermission('records.write') ? 'collect' : 'due']) }}">
            <div class="skpi-top"><span>FEES DUE (ALL YEARS)</span>@if($dueFees > 0)<span class="skpi-crit">CRITICAL</span>@else<span class="skpi-ico"><x-erp-icon name="check"/></span>@endif</div>
            <strong>₹{{ number_format($dueFees, 0) }}</strong>
        </a>
        @endif
        @if($du->hasPermission('module.accounts_ledger'))
        <a class="skpi-card" style="background:linear-gradient(135deg,#4c1d95,#6d28d9)" href="{{ route('erp.index', 'accounts_ledger') }}">
            <div class="skpi-top"><span>INCOME</span><span class="skpi-ico"><x-erp-icon name="chart"/></span></div>
            <strong>₹{{ number_format($incomeTotal, 0) }}</strong>
        </a>
        @endif
        @if($du->hasPermission('module.ptm_meetings'))
        <a class="skpi-card" style="background:linear-gradient(135deg,#92400e,#b45309)" href="{{ route('erp.index', 'ptm_meetings') }}">
            <div class="skpi-top"><span>PTM / LEAVES</span><span class="skpi-ico"><x-erp-icon name="calendar"/></span></div>
            <strong>{{ number_format($leavesCount) }}</strong>
        </a>
        @endif
        @if($du->hasPermission('module.classes') || $du->hasPermission('module.students'))
        <div class="skpi-card" style="background:linear-gradient(135deg,#065f46,#047857)">
            <div class="skpi-top"><span>CAPACITY</span><span class="skpi-ico"><x-erp-icon name="school"/></span></div>
            <strong>{{ $capacityPct }}%</strong>
        </div>
        @endif
    </section>
@endif

{{-- Main 2-Column Workspace + Right Sidebar --}}
<div class="school-main-grid">
    <div style="display:grid;gap:16px;align-content:start">
        @if($isTeacherView)
            {{-- Teacher Daily Workspace: Today's Schedule + Homework & Tasks --}}
            <div class="grid-2" style="gap:16px;align-items:stretch;margin-bottom:0">
                {{-- Today's Schedule & Live Classes --}}
                <section class="card">
                    <header class="card-header" style="min-height:54px">
                        <div style="display:flex;align-items:center;gap:8px">
                            <x-erp-icon name="calendar" style="color:#4f46e5;width:16px;height:16px"/>
                            <h2 style="font-size:14px">Today's Schedule</h2>
                        </div>
                        <div style="display:flex;align-items:center;gap:8px">
                            <span class="badge indigo">{{ strtoupper($td['todayDayName'] ?? $nowLocal->format('l')) }}</span>
                            @if($du->hasPermission('module.timetable'))
                                <a href="{{ route('erp.index', 'timetable') }}" class="teacher-card-link">Timetable →</a>
                            @endif
                        </div>
                    </header>
                    <div class="card-body" style="display:grid;gap:10px;align-content:start">
                        @php
                            $todaySchedule = $td['todaySchedule'] ?? collect();
                            $upcomingLive = $td['upcomingLiveClasses'] ?? collect();
                        @endphp
                        @forelse($todaySchedule as $slot)
                            <div class="teacher-list-item">
                                <div class="teacher-time-chip">
                                    <strong>{{ \Illuminate\Support\Str::substr((string) ($slot->starts ?? ''), 0, 5) }}</strong>
                                    <small>{{ \Illuminate\Support\Str::substr((string) ($slot->ends ?? ''), 0, 5) }}</small>
                                </div>
                                <div style="min-width:0;flex:1">
                                    <strong style="display:block;font-size:13px;color:var(--ink)">{{ $slot->name }}</strong>
                                    <small style="color:var(--muted);font-size:11.5px">
                                        {{ $slot->class_name ?? 'Class' }}@if(!empty($slot->teacher_name) && empty($td['staffId'])) · {{ $slot->teacher_name }}@endif
                                    </small>
                                </div>
                            </div>
                        @empty
                            <div class="teacher-empty-box">
                                <p>No classes scheduled for {{ $td['todayDayName'] ?? 'today' }}.</p>
                                @if($du->hasPermission('module.timetable'))
                                    <a href="{{ route('erp.index', 'timetable') }}" class="button secondary" style="min-height:32px;font-size:12px">Open Timetable</a>
                                @endif
                            </div>
                        @endforelse

                        @if($upcomingLive->isNotEmpty())
                            <div style="border-top:1px solid var(--line);padding-top:10px;margin-top:2px;display:grid;gap:8px">
                                <div style="display:flex;justify-content:space-between;align-items:center">
                                    <small style="font-weight:700;letter-spacing:.04em;color:var(--muted)">UPCOMING LIVE CLASSES</small>
                                    @if($du->hasPermission('module.live_classes'))
                                        <a href="{{ route('erp.index', 'live_classes') }}" class="teacher-card-link">Manage →</a>
                                    @endif
                                </div>
                                @foreach($upcomingLive as $lc)
                                    <div class="teacher-list-item is-compact">
                                        <div style="min-width:0;flex:1">
                                            <strong style="font-size:12.5px;color:var(--ink)">{{ $lc->name }}</strong>
                                            <small style="display:block;color:var(--muted);font-size:11px">
                                                {{ $lc->class_name ?? 'Class' }} · {{ $lc->platform }} · {{ \Illuminate\Support\Carbon::parse($lc->class_date)->format('M d') }} {{ \Illuminate\Support\Str::substr((string) ($lc->starts_at ?? ''), 0, 5) }}
                                            </small>
                                        </div>
                                        <span class="badge {{ $lc->status === 'Live' ? 'rose' : 'green' }}">{{ $lc->status }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>

                {{-- Homework, Lesson Plans & Teaching Tasks --}}
                <section class="card">
                    <header class="card-header" style="min-height:54px">
                        <div style="display:flex;align-items:center;gap:8px">
                            <x-erp-icon name="book" style="color:#f59e0b;width:16px;height:16px"/>
                            <h2 style="font-size:14px">Homework &amp; Teaching Tasks</h2>
                        </div>
                        @if($du->hasPermission('module.homework'))
                            <a href="{{ route('erp.index', 'homework') }}" class="teacher-card-link">All Homework →</a>
                        @endif
                    </header>
                    <div class="card-body" style="display:grid;gap:10px;align-content:start">
                        <div class="teacher-pulse-strip">
                            @if($du->hasPermission('module.lesson_plans'))
                                <a href="{{ route('erp.index', 'lesson_plans') }}" class="teacher-pulse-pill">
                                    <span>Lesson Plans</span>
                                    <strong>{{ ($td['upcomingLessonPlans'] ?? collect())->count() }}</strong>
                                </a>
                            @endif
                            @if($du->hasPermission('module.osm_evaluations'))
                                <a href="{{ route('erp.index', 'osm_evaluations') }}" class="teacher-pulse-pill">
                                    <span>Pending Grading</span>
                                    <strong>{{ $td['pendingEvaluationsCount'] ?? 0 }}</strong>
                                </a>
                            @endif
                            @if($du->hasPermission('module.chat_messages'))
                                <a href="{{ route('erp.index', 'chat_messages') }}" class="teacher-pulse-pill">
                                    <span>Unread Chats</span>
                                    <strong>{{ $td['unreadChatCount'] ?? 0 }}</strong>
                                </a>
                            @endif
                        </div>

                        @php $recentHomework = $td['recentHomework'] ?? collect(); @endphp
                        @forelse($recentHomework as $hw)
                            <div class="teacher-list-item is-compact">
                                <div style="min-width:0;flex:1">
                                    <strong style="display:block;font-size:12.5px;color:var(--ink);white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $hw->name }}</strong>
                                    <small style="color:var(--muted);font-size:11px">
                                        {{ $hw->subject }} · {{ $hw->class_name ?? 'Class' }} · Due {{ \Illuminate\Support\Carbon::parse($hw->due_date)->format('M d') }}
                                    </small>
                                </div>
                                <span class="badge {{ $hw->status === 'Graded' ? 'green' : ($hw->status === 'Submitted' ? 'amber' : 'indigo') }}">{{ $hw->status }}</span>
                            </div>
                        @empty
                            <div class="teacher-empty-box">
                                <p>No homework assignments created yet.</p>
                                @if($du->hasPermission('module.homework') && $du->hasPermission('records.write'))
                                    <a href="{{ route('erp.index', ['module' => 'homework', 'new' => 1]) }}" class="button secondary" style="min-height:32px;font-size:12px">+ Assign Homework</a>
                                @endif
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>
        @else
            @php
                $showFinChart = $du->hasPermission('module.accounts_ledger') || $du->hasPermission('reports.fee-collections');
                $showLiveProtocol = $du->hasPermission('records.write');
            @endphp
            @if($showFinChart || $showLiveProtocol)
            <div class="{{ ($showFinChart && $showLiveProtocol) ? 'grid-2' : '' }}" style="gap:16px;align-items:stretch;margin-bottom:0">
                @if($showFinChart)
                {{-- Financial Performance (Last 15 Days) --}}
                <section class="card">
                    <header class="card-header" style="min-height:54px">
                        <div style="display:flex;align-items:center;gap:8px">
                            <x-erp-icon name="chart" style="color:#4f46e5;width:16px;height:16px"/>
                            <h2 style="font-size:14px">Financial Performance <small style="font-weight:400;color:var(--muted)">(Last 15 Days)</small></h2>
                        </div>
                    </header>
                    <div class="card-body">
                        <svg viewBox="0 0 530 175" style="width:100%;height:190px;display:block">
                            <line x1="24" y1="30" x2="500" y2="30" stroke="#e2e8f0" stroke-dasharray="3 3"/>
                            <line x1="24" y1="70" x2="500" y2="70" stroke="#e2e8f0" stroke-dasharray="3 3"/>
                            <line x1="24" y1="110" x2="500" y2="110" stroke="#e2e8f0" stroke-dasharray="3 3"/>
                            <line x1="24" y1="148" x2="500" y2="148" stroke="#cbd5e1"/>
                            <polygon points="{{ $finArea }}" fill="rgba(79,70,229,0.14)"/>
                            <polyline points="{{ $finLine }}" fill="none" stroke="#4f46e5" stroke-width="2.4" stroke-linejoin="round"/>
                            @foreach($financialSeries as $idx => $pt)
                                @php $cx = 24 + ($idx * 34); $cy = 148 - round(($pt['value'] / $maxFin) * 124); @endphp
                                <circle cx="{{ $cx }}" cy="{{ $cy }}" r="3" fill="#fff" stroke="#4f46e5" stroke-width="1.8"/>
                                @if($idx % 3 === 0)
                                    <text x="{{ $cx }}" y="166" font-size="9" fill="#64748b" text-anchor="middle">{{ $pt['label'] }}</text>
                                @endif
                            @endforeach
                        </svg>
                    </div>
                </section>
                @endif

                @if($showLiveProtocol)
                {{-- Live Protocol --}}
                <section class="card">
                    <header class="card-header" style="min-height:54px">
                        <div style="display:flex;align-items:center;gap:8px">
                            <x-erp-icon name="activity" style="color:#e11d48;width:16px;height:16px"/>
                            <h2 style="font-size:14px">Live Protocol</h2>
                        </div>
                        <span class="badge rose">LIVE</span>
                    </header>
                    <div class="card-body" style="padding:10px 14px;max-height:220px;overflow:auto">
                        @forelse($liveProtocol as $ev)
                            <div style="display:flex;gap:10px;padding:7px 0;border-bottom:1px solid var(--line);font-size:12px">
                                <span style="color:var(--muted);font-family:Consolas,monospace;font-size:11px;white-space:nowrap">{{ \Illuminate\Support\Carbon::parse($ev->created_at)->timezone($tz)->format('H:i:s') }}</span>
                                <span style="color:var(--ink)">{{ $ev->event }} <small style="color:var(--muted)">— {{ $ev->actor }}</small></span>
                            </div>
                        @empty
                            <p class="empty">No live events recorded yet.</p>
                        @endforelse
                    </div>
                </section>
                @endif
            </div>
            @endif
        @endif

        {{-- Quick Actions --}}
        <section class="card">
            <header class="card-header" style="min-height:56px">
                <div style="display:flex;align-items:center;gap:8px">
                    <x-erp-icon name="grid" style="color:#f59e0b;width:17px;height:17px"/>
                    <h2>Quick Actions</h2>
                </div>
                <div class="row-actions">
                    <input type="search" id="school-qa-search" placeholder="{{ $isTeacherView ? 'Find an app... (e.g. Attendance, Homework)' : 'Find an app... (e.g. Fees)' }}" style="min-height:34px;border:1px solid var(--line);border-radius:999px;padding:5px 14px;font-size:12px;width:225px">
                    <a href="{{ route('suite.navigator') }}" class="button secondary" style="min-height:34px;font-size:12px">View All</a>
                </div>
            </header>
            <div class="card-body">
                <div class="qa-grid" id="school-qa-grid">
                    @forelse($quickActions as [$qaLabel, $qaIcon, $qaColor, $qaPerm, $qaUrl])
                        <a href="{{ $qaUrl }}" class="qa-tile" data-qa-label="{{ strtolower($qaLabel) }}">
                            <span class="qa-ico" style="background:{{ $qaColor }}"><x-erp-icon :name="$qaIcon" style="width:16px;height:16px"/></span>
                            <span class="qa-label">{{ $qaLabel }}</span>
                            <span class="qa-arrow" aria-hidden="true">→</span>
                        </a>
                    @empty
                        <p class="empty">No quick actions available for your role.</p>
                    @endforelse
                </div>
            </div>
        </section>

        @if($isTeacherView && $du->hasPermission('records.write'))
            {{-- Live Protocol (Full Width below Quick Actions for Teacher) --}}
            <section class="card">
                <header class="card-header" style="min-height:50px">
                    <div style="display:flex;align-items:center;gap:8px">
                        <x-erp-icon name="activity" style="color:#e11d48;width:16px;height:16px"/>
                        <h2 style="font-size:14px">Live Protocol</h2>
                    </div>
                    <span class="badge rose">LIVE</span>
                </header>
                <div class="card-body" style="padding:10px 16px;max-height:200px;overflow:auto">
                    @forelse($liveProtocol as $ev)
                        <div style="display:flex;gap:10px;padding:7px 0;border-bottom:1px solid var(--line);font-size:12px">
                            <span style="color:var(--muted);font-family:Consolas,monospace;font-size:11px;white-space:nowrap">{{ \Illuminate\Support\Carbon::parse($ev->created_at)->timezone($tz)->format('H:i:s') }}</span>
                            <span style="color:var(--ink)">{{ $ev->event }} <small style="color:var(--muted)">— {{ $ev->actor }}</small></span>
                        </div>
                    @empty
                        <p class="empty">No live events recorded yet.</p>
                    @endforelse
                </div>
            </section>
        @endif
    </div>

    {{-- Right Sidebar: Upcoming Events, Birthdays, Official Notices --}}
    <aside style="display:grid;gap:16px;align-content:start">
        <section class="card">
            <header class="card-header" style="min-height:50px">
                <div style="display:flex;align-items:center;gap:8px"><x-erp-icon name="calendar" style="color:#16a34a;width:16px;height:16px"/><h2 style="font-size:14px">Upcoming Events</h2></div>
            </header>
            <div class="card-body" style="display:grid;gap:8px">
                @forelse($upcomingEvents as $ev)
                    <div style="display:flex;align-items:center;gap:10px;font-size:12.5px">
                        <span style="width:9px;height:9px;border-radius:50%;border:2px solid #16a34a;flex:none"></span>
                        <div><strong>{{ $ev->name }}</strong><small style="display:block;color:var(--muted)">{{ \Illuminate\Support\Carbon::parse($ev->day)->format('M d, Y') }}</small></div>
                    </div>
                @empty
                    <p style="font-size:12px;color:var(--muted);margin:0">No upcoming events scheduled.</p>
                @endforelse
            </div>
        </section>

        <section class="card">
            <header class="card-header" style="min-height:50px">
                <div style="display:flex;align-items:center;gap:8px"><x-erp-icon name="badge" style="color:#e11d48;width:16px;height:16px"/><h2 style="font-size:14px">Birthdays</h2></div>
            </header>
            <div class="card-body">
                @if(!($dobAvailable ?? false))
                    <p style="font-size:12px;color:var(--muted);margin:0;text-align:center">Student dates of birth are not recorded yet.</p>
                @elseif($birthdays->isEmpty())
                    <p style="font-size:12px;color:var(--muted);margin:0;text-align:center">No birthdays this week.</p>
                @else
                    <div style="display:grid;gap:6px;font-size:12px">
                        @foreach($birthdays as $b)
                            <div style="display:flex;justify-content:space-between"><strong>{{ $b->name }}</strong><small style="color:var(--muted)">Adm #{{ $b->admission }}</small></div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <section class="card">
            <header class="card-header" style="min-height:50px">
                <div style="display:flex;align-items:center;gap:8px"><x-erp-icon name="bell" style="color:#f59e0b;width:16px;height:16px"/><h2 style="font-size:14px">Official Notices</h2></div>
                @if($du->hasPermission('module.notices'))
                    <a href="{{ route('erp.index', 'notices') }}" class="teacher-card-link">View →</a>
                @endif
            </header>
            <div class="card-body" style="display:grid;gap:10px">
                @forelse($officialNotices as $not)
                    <div style="padding:10px 12px;border:1px solid var(--line);border-radius:10px;background:var(--canvas)">
                        <div style="display:flex;justify-content:space-between;gap:8px;align-items:baseline">
                            <strong style="font-size:12.5px;color:var(--ink)">{{ $not->name }}</strong>
                            <small style="color:var(--muted);font-size:10.5px;white-space:nowrap">{{ $not->day ? \Illuminate\Support\Carbon::parse($not->day)->format('M d') : '' }}</small>
                        </div>
                        <small style="display:block;color:var(--muted);margin-top:4px;font-size:11.5px;line-height:1.45">{{ Str::limit($not->body ?? '', 70) }}</small>
                    </div>
                @empty
                    <p style="font-size:12px;color:var(--muted);margin:0">No official notices posted.</p>
                @endforelse
            </div>
        </section>
    </aside>
</div>

<style>
.school-hero{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;background:var(--panel);border:1px solid var(--line);border-radius:14px;padding:16px 20px;box-shadow:0 2px 10px rgba(15,23,42,.04)}
.school-hero.is-teacher{border-left:4px solid #4f46e5;background:linear-gradient(135deg,var(--panel) 0%,rgba(79,70,229,.04) 100%)}
.badge.indigo{background:#eef2ff;color:#4338ca;border:1px solid #c7d2fe}
html[data-mode="dark"] .badge.indigo{background:rgba(79,70,229,.22);color:#c7d2fe;border-color:rgba(99,102,241,.4)}
.teacher-cta-btn{min-height:34px;font-size:12px;gap:6px;padding:6px 12px;border-radius:999px}
.school-updates-pill{display:inline-flex;align-items:center;gap:8px;background:var(--canvas);border:1px solid var(--line);border-radius:999px;padding:6px 13px;font-size:12px;color:var(--ink);font-weight:500}
.school-kpi-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(155px,1fr));gap:12px;margin-bottom:16px}
.school-kpi-row.is-compact{grid-template-columns:repeat(auto-fit,minmax(190px,1fr))}
.skpi-card{position:relative;overflow:hidden;border-radius:13px;padding:14px 16px;color:#fff;display:flex;flex-direction:column;justify-content:space-between;min-height:92px;box-shadow:0 6px 16px rgba(15,23,42,.10);transition:transform .15s,box-shadow .15s}
.skpi-card:hover{transform:translateY(-2px);box-shadow:0 10px 22px rgba(15,23,42,.15)}
.skpi-top{display:flex;justify-content:space-between;align-items:center;gap:6px;font-size:10px;font-weight:800;letter-spacing:.05em;opacity:.95}
.skpi-ico{width:28px;height:28px;border-radius:8px;background:rgba(255,255,255,.18);display:inline-grid;place-items:center;flex:none}
.skpi-ico .icon{width:15px;height:15px}
.skpi-card strong{font-size:22px;font-weight:800;letter-spacing:-.02em;margin-top:8px}
.skpi-sub{font-size:11px;opacity:.82;margin-top:4px;font-weight:500}
.skpi-pill{background:rgba(255,255,255,.22);color:#fff;font-size:10px;font-weight:800;padding:2px 7px;border-radius:999px}
.skpi-crit{background:#ef4444;color:#fff;font-size:8.5px;padding:2px 6px;border-radius:999px}
.school-main-grid{display:grid;grid-template-columns:minmax(0,1.95fr) minmax(275px,0.75fr);gap:16px;align-items:start}
.teacher-card-link{font-size:11.5px;font-weight:700;color:var(--accent);white-space:nowrap}
.teacher-card-link:hover{text-decoration:underline}
.teacher-list-item{display:flex;align-items:center;gap:11px;padding:9px 11px;border:1px solid var(--line);border-radius:10px;background:var(--canvas)}
.teacher-list-item.is-compact{padding:8px 10px}
.teacher-time-chip{display:flex;flex-direction:column;align-items:center;justify-content:center;min-width:54px;padding:5px 7px;border-radius:8px;background:rgba(79,70,229,.10);color:#4338ca;line-height:1.15}
html[data-mode="dark"] .teacher-time-chip{background:rgba(99,102,241,.22);color:#c7d2fe}
.teacher-time-chip strong{font-size:11.5px;font-weight:800}
.teacher-time-chip small{font-size:10px;opacity:.8}
.teacher-pulse-strip{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
.teacher-pulse-pill{display:flex;flex-direction:column;gap:2px;padding:8px 10px;border:1px solid var(--line);border-radius:10px;background:var(--canvas);transition:border-color .14s,transform .14s}
.teacher-pulse-pill:hover{border-color:var(--accent);transform:translateY(-1px)}
.teacher-pulse-pill span{font-size:10.5px;color:var(--muted);font-weight:600}
.teacher-pulse-pill strong{font-size:16px;color:var(--ink);font-weight:800}
.teacher-empty-box{padding:14px;border:1px dashed var(--line);border-radius:10px;text-align:center;display:grid;gap:8px;justify-items:center}
.teacher-empty-box p{margin:0;font-size:12px;color:var(--muted)}
.qa-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(195px,1fr));gap:10px}
.qa-tile{display:flex;align-items:center;gap:11px;padding:10px 12px;border-radius:11px;border:1px solid var(--line);background:var(--panel);color:var(--ink);font-size:12.5px;font-weight:700;transition:transform .14s,border-color .14s,box-shadow .14s}
.qa-tile:hover{transform:translateY(-2px);border-color:var(--accent);box-shadow:0 6px 16px rgba(15,23,42,.08)}
.qa-ico{width:34px;height:34px;border-radius:9px;color:#fff;display:inline-grid;place-items:center;flex:none;box-shadow:0 3px 8px rgba(15,23,42,.12)}
.qa-label{min-width:0;flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.qa-arrow{color:var(--muted);font-size:13px;font-weight:700;transition:transform .14s,color .14s}
.qa-tile:hover .qa-arrow{transform:translateX(2px);color:var(--accent)}
@media(max-width:1280px){.school-kpi-row:not(.is-compact){grid-template-columns:repeat(4,minmax(0,1fr))}}
@media(max-width:980px){.school-main-grid{grid-template-columns:1fr}.school-kpi-row.is-compact{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:560px){.school-kpi-row,.school-kpi-row.is-compact{grid-template-columns:repeat(2,minmax(0,1fr))}.qa-grid{grid-template-columns:1fr}.teacher-pulse-strip{grid-template-columns:1fr}}
</style>

<script>
document.getElementById('school-qa-search')?.addEventListener('input', (e) => {
    const q = e.target.value.trim().toLowerCase();
    document.querySelectorAll('#school-qa-grid .qa-tile').forEach(tile => {
        tile.hidden = q !== '' && !tile.dataset.qaLabel.includes(q);
    });
});
</script>
@endsection

