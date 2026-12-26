@extends('erp.layout')
@section('title', 'Finance & Fees')
@section('content')
@php $canWriteFees = auth()->user()->hasPermission('records.write'); @endphp
<div class="page-heading">
    <div>
        <h1>Finance &amp; Fees</h1>
        <p>{{ auth()->user()->isStudentParent() ? 'View your fee summary, pending dues, and challans.' : 'Manage fee types, collection, due slips, and transactions across ' . ($school->name ?? 'your school') . '.' }}</p>
    </div>
    @if($canWriteFees)
    <div class="heading-actions">
        <a href="{{ route('erp.index', 'late_fine_rules') }}" class="button secondary">Late Fine Rules</a>
        <a href="{{ route('suite.fees.workspace', ['tab' => 'collect']) }}" class="button" style="background:#4f46e5;color:#fff"><x-erp-icon name="wallet"/> Collect Fees</a>
    </div>
    @endif
</div>

{{-- Finance Sub-navigation Tabs --}}
<div class="subnav-pills" style="align-items:center">
    @foreach([
        ['dashboard', 'Dashboard', true],
        ['collect', 'Collect Fees', $canWriteFees],
        ['due', 'Search Due Fees', true],
        ['transactions', 'All Transactions', $canWriteFees],
        ['online', 'Online Transactions', $canWriteFees],
        ['challans', 'Fee Challans', true],
        ['assign', 'Assign Fees', $canWriteFees],
    ] as [$tKey, $tLabel, $tAllowed])
        @if($tAllowed)
            <a class="subnav-pill {{ $tab === $tKey ? 'active' : '' }}" href="{{ route('suite.fees.workspace', ['tab' => $tKey]) }}">{{ $tLabel }}</a>
        @endif
    @endforeach

    @if($canWriteFees)
    <div class="dropdown" data-dropdown>
        <button type="button" class="subnav-pill" style="border:1px solid var(--line);cursor:pointer" data-dropdown-toggle>More Menu ▾</button>
        <div class="dropdown-menu" data-dropdown-menu hidden style="min-width:200px">
            @foreach([
                'carry-forward' => 'Fees Carry Forward',
                'groups' => 'Fee Groups',
                'discounts' => 'Fees Discount',
                'types' => 'Fee Types',
                'due-slip' => 'Generate Due Slip',
                'due-history' => 'Due Slip History',
                'audit' => 'Fee Data Audit',
                'import' => 'Import Center',
                'late-fines' => 'Late Fine Rules',
            ] as $mKey => $mLabel)
                <a class="dropdown-item {{ $tab === $mKey ? 'is-active' : '' }}" href="{{ route('suite.fees.workspace', ['tab' => $mKey]) }}">{{ $mLabel }}</a>
            @endforeach
        </div>
    </div>
    @endif
</div>

@if($tab === 'dashboard')
    {{-- KPI Summary Row --}}
    <div class="stat-grid" style="grid-template-columns:repeat(4,minmax(0,1fr))">
        <div class="card stat" style="border-left:4px solid #0284c7">
            <small>TOTAL ASSIGNED</small>
            <strong>₹{{ number_format($totalAssigned, 0) }}</strong>
            <span>All assigned fee items</span>
        </div>
        <div class="card stat" style="border-left:4px solid #16a34a">
            <small>TOTAL COLLECTED</small>
            <strong style="color:#16a34a">₹{{ number_format($totalCollected, 0) }}</strong>
            <span>Successfully collected</span>
        </div>
        <div class="card stat" style="border-left:4px solid #dc2626">
            <small>DUE NOW</small>
            <strong style="color:#dc2626">₹{{ number_format($totalDue, 0) }}</strong>
            <span>{{ $defaultersCount ?? $topDefaulters->count() }} student(s) with dues</span>
        </div>
        <div class="card stat" style="border-left:4px solid #4f46e5">
            <small>COLLECTED TODAY</small>
            <strong style="color:#4f46e5">₹{{ number_format($collectedToday, 0) }}</strong>
            <span>{{ now('Asia/Kolkata')->format('d M, Y') }}</span>
        </div>
    </div>

    {{-- Overall Collection Progress --}}
    <section class="card card-body" style="margin-bottom:16px">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
            <div>
                <strong style="font-size:13.5px">Overall Collection Progress</strong>
                <small style="display:block;color:var(--muted)">Percentage of assigned fees successfully collected.</small>
            </div>
            <strong style="font-size:20px;color:#d97706">{{ $collectionPct }}%</strong>
        </div>
        <div style="height:10px;background:#e2e8f0;border-radius:999px;overflow:hidden">
            <div style="height:100%;width:{{ min(100, $collectionPct) }}%;background:linear-gradient(90deg,#f59e0b,#16a34a)"></div>
        </div>
    </section>

    @php
        $maxTrend = max(1, collect($trendSeries)->max('value'));
        $tPts = [];
        foreach ($trendSeries as $idx => $pt) {
            $x = 24 + ($idx * 34);
            $y = 148 - round(($pt['value'] / $maxTrend) * 124);
            $tPts[] = "{$x},{$y}";
        }
        $tLine = implode(' ', $tPts);
        $tArea = "24,148 {$tLine} " . (24 + (max(0, count($trendSeries) - 1) * 34)) . ",148";
    @endphp

    <div class="grid-2" style="gap:16px;margin-bottom:16px;align-items:start">
        <section class="card">
            <header class="card-header" style="min-height:52px"><div><h2>Collection Trend <small style="font-weight:400;color:var(--muted)">(Last 15 Days)</small></h2></div></header>
            <div class="card-body">
                <svg viewBox="0 0 530 175" style="width:100%;height:190px;display:block">
                    <line x1="24" y1="30" x2="500" y2="30" stroke="#e2e8f0" stroke-dasharray="3 3"/>
                    <line x1="24" y1="85" x2="500" y2="85" stroke="#e2e8f0" stroke-dasharray="3 3"/>
                    <line x1="24" y1="148" x2="500" y2="148" stroke="#cbd5e1"/>
                    <polygon points="{{ $tArea }}" fill="rgba(79,70,229,0.14)"/>
                    <polyline points="{{ $tLine }}" fill="none" stroke="#4f46e5" stroke-width="2.4" stroke-linejoin="round"/>
                    @foreach($trendSeries as $idx => $pt)
                        @php $cx = 24 + ($idx * 34); $cy = 148 - round(($pt['value'] / $maxTrend) * 124); @endphp
                        <circle cx="{{ $cx }}" cy="{{ $cy }}" r="3" fill="#fff" stroke="#4f46e5" stroke-width="1.8"/>
                        @if($idx % 3 === 0)<text x="{{ $cx }}" y="166" font-size="9" fill="#64748b" text-anchor="middle">{{ $pt['label'] }}</text>@endif
                    @endforeach
                </svg>
            </div>
        </section>

        <section class="card">
            <header class="card-header" style="min-height:52px"><div><h2>Due vs Paid by Class</h2></div></header>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Class</th><th>Paid</th><th>Due</th></tr></thead>
                    <tbody>
                        @forelse($classBreakdown as $cb)
                            <tr>
                                <td><strong>{{ $cb->class_name }}</strong></td>
                                <td class="price-green">₹{{ number_format($cb->paid_total, 2) }}</td>
                                <td style="color:#dc2626;font-weight:700">₹{{ number_format($cb->due_total, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="empty">No class fee records yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div class="grid-2" style="gap:16px;align-items:start">
        <section class="card">
            <header class="card-header" style="min-height:52px">
                <div><h2 style="color:#dc2626">{{ $canWriteFees ? 'Top Defaulters' : 'My Pending Dues' }}</h2></div>
                @if($canWriteFees)<a class="text-link" href="{{ route('suite.fees.workspace', ['tab' => 'collect']) }}">View all →</a>@endif
            </header>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Student</th><th>Adm. No</th><th>Class</th><th>Due</th><th>Action</th></tr></thead>
                    <tbody>
                        @forelse($topDefaulters as $def)
                            <tr>
                                <td>
                                    @if(auth()->user()->hasPermission('module.students'))
                                        <a class="text-link" href="{{ route('suite.students.profile', $def->student_id) }}">{{ $def->student_name }}</a>
                                    @else
                                        <strong>{{ $def->student_name }}</strong>
                                    @endif
                                </td>
                                <td>{{ $def->admission }}</td>
                                <td>{{ $def->class_name ?? '—' }}</td>
                                <td style="color:#dc2626;font-weight:700">₹{{ number_format($def->due_total, 2) }}</td>
                                <td>@if($canWriteFees)<a class="button" style="background:#0284c7;color:#fff;min-height:28px;padding:4px 10px;font-size:11.5px" href="{{ route('suite.fees.workspace', ['tab' => 'collect', 'student_id' => $def->student_id]) }}">Collect</a>@else<span class="badge amber">Due</span>@endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty">No pending defaulters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <header class="card-header" style="min-height:52px"><div><h2>Recent Collections</h2></div></header>
            <div class="card-body" style="display:grid;gap:8px">
                @forelse($recentTx as $tx)
                    <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 10px;border:1px solid var(--line);border-radius:8px">
                        <div>
                            <strong style="display:block;font-size:12.5px">{{ $tx->student_name }}</strong>
                            <small style="color:var(--muted)">{{ $tx->name }} · {{ $tx->day }}</small>
                        </div>
                        <strong class="price-green">₹{{ number_format((float) ($tx->paid_amount ?? $tx->net_amount ?? $tx->amount), 2) }}</strong>
                    </div>
                @empty
                    <p class="empty">No collections recorded yet.</p>
                @endforelse
            </div>
        </section>
    </div>

@elseif($tab === 'collect')
    @if($selectedStudent)
        @php
            $sAssigned = (float) $studentFees->sum('amount');
            $sConcession = (float) $studentFees->sum(fn ($f) => (float) ($f->discount_amount ?? 0));
            $sPaid = (float) $studentFees->where('status', 'Paid')->sum(fn ($f) => (float) ($f->paid_amount ?? \App\Support\FeeDiscountHelper::netPayable($f)));
            $sBalance = (float) $studentFees->where('status', 'Pending')->sum(fn ($f) => \App\Support\FeeDiscountHelper::netPayable($f));
            $paidCount = $studentFees->where('status', 'Paid')->count();
            $walletBal = (float) (\Illuminate\Support\Facades\DB::table('canteen_wallets')->where('student_id', $selectedStudent->id)->value('balance') ?? 0);
        @endphp

        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;flex-wrap:wrap;gap:10px">
            <div class="row-actions" style="gap:6px">
                <span class="badge amber" style="padding:6px 12px;font-size:12px">All years</span>
                <span class="badge gray" style="padding:6px 12px;font-size:12px;background:#fff;border:1px solid var(--line)">This session</span>
            </div>
            <a href="{{ route('suite.fees.workspace', ['tab' => 'collect']) }}" class="button secondary" style="min-height:32px;padding:4px 12px;font-size:12px">← Back</a>
        </div>

        {{-- Polished Student Header Card --}}
        <section class="card" style="margin-bottom:16px">
            <div class="card-body fee-student-hero">
                <div class="fee-hero-left">
                    <div style="text-align:center;flex:none">
                        <div style="width:68px;height:68px;border-radius:50%;background:linear-gradient(135deg,#0284c7,#4f46e5);color:#fff;font-size:24px;font-weight:800;display:grid;place-items:center;margin:0 auto 8px;border:3px solid #e0f2fe">
                            {{ mb_strtoupper(mb_substr($selectedStudent->name, 0, 1)) }}
                        </div>
                        @if(auth()->user()->hasPermission('module.students'))
                            <a href="{{ route('suite.students.profile', $selectedStudent->id) }}" class="button secondary" style="min-height:26px;padding:2px 10px;font-size:11px;border-color:#93c5fd;color:#0284c7">
                                <x-erp-icon name="user" style="width:12px;height:12px"/> View Profile
                            </a>
                        @endif
                    </div>

                    <div style="flex:1;min-width:220px">
                        <h2 style="margin:0 0 4px;font-size:18px">{{ $selectedStudent->name }}</h2>
                        <span class="badge cyan" style="margin-bottom:12px;display:inline-block">{{ $selectedStudent->class_name ?? 'Unassigned' }}</span>
                        <div class="fee-meta-grid">
                            <div><small>SESSION</small><strong style="color:#0284c7">{{ now()->format('Y') }}-{{ now()->addYear()->format('Y') }}</strong></div>
                            <div><small>ADMISSION NO</small><strong>{{ $selectedStudent->admission }}</strong></div>
                            <div><small>STATUS</small><strong>{{ $selectedStudent->status }}</strong></div>
                            <div><small>GUARDIAN NAME</small><strong>{{ $selectedStudent->guardian }}</strong></div>
                            <div><small>MOBILE NUMBER</small><strong>{{ $selectedStudent->phone }}</strong></div>
                            <div><small>SCHOOL</small><strong>{{ $school->name ?? 'Campus' }}</strong></div>
                        </div>
                    </div>
                </div>

                <div class="fee-kpi-6">
                    <div class="fkpi" style="background:#f8fafc;border-color:#e2e8f0"><small>TOTAL ASSIGNED</small><strong>₹{{ number_format($sAssigned, 2) }}</strong></div>
                    <div class="fkpi" style="background:#ecfdf5;border-color:#bbf7d0"><small style="color:#15803d">TOTAL PAID</small><strong style="color:#16a34a">₹{{ number_format($sPaid, 2) }}</strong></div>
                    <div class="fkpi" style="background:#fefce8;border-color:#fde68a"><small style="color:#a16207">CONCESSION</small><strong style="color:#ca8a04">₹{{ number_format($sConcession, 2) }}</strong></div>
                    <div class="fkpi" style="background:#fff7ed;border-color:#fed7aa"><small style="color:#c2410c">FINE</small><strong style="color:#ea580c">₹0.00</strong></div>
                    <div class="fkpi" style="background:#fef2f2;border-color:#fecaca"><small style="color:#b91c1c">BALANCE DUE</small><strong style="color:#dc2626">₹{{ number_format($sBalance, 2) }}</strong></div>
                    <div class="fkpi" style="background:#f0f9ff;border-color:#bae6fd"><small style="color:#0369a1">WALLET BALANCE</small><strong style="color:#0284c7">₹{{ number_format($walletBal, 2) }}</strong></div>
                </div>
            </div>
        </section>

        <form method="post" action="{{ route('suite.fees.collect') }}">
            @csrf
            <input type="hidden" name="student_id" value="{{ $selectedStudent->id }}">

            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;flex-wrap:wrap;gap:8px">
                @if($studentFees->where('status', 'Pending')->isNotEmpty() && auth()->user()->hasPermission('records.write'))
                    <div class="row-actions" style="gap:8px;flex-wrap:wrap">
                        <button type="submit" class="button" style="background:#38bdf8;color:#fff;border-radius:8px;box-shadow:0 4px 12px rgba(56,189,248,.28)"><x-erp-icon name="check"/> Collect Selected</button>
                        @if($feeDiscounts->isNotEmpty())
                            <select name="discount_id" style="min-height:36px;padding:4px 10px;border:1px solid var(--line);border-radius:8px;font-size:12.5px">
                                <option value="">— No Discount —</option>
                                @foreach($feeDiscounts as $fd)
                                    <option value="{{ $fd->id }}" @selected(($selectedDiscountId ?? 0) == $fd->id)>
                                        {{ $fd->name }} ({{ $fd->code }} · {{ $fd->discount_type === 'Percentage' ? rtrim(rtrim(number_format((float) $fd->value, 2), '0'), '.').'%' : '₹'.number_format((float) $fd->value, 2) }})
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit" formaction="{{ route('suite.fees.discounts.apply') }}" class="button secondary" style="min-height:36px">Apply Discount</button>
                        @endif
                    </div>
                @else
                    <span class="badge green">All fees settled</span>
                @endif
                <div class="row-actions" style="gap:6px">
                    <button type="button" class="button secondary" style="min-height:30px;padding:4px 10px;font-size:11.5px" onclick="document.querySelectorAll('.fee-chk').forEach(c => c.checked = true)">Select All Unpaid</button>
                    <button type="button" class="button secondary" style="min-height:30px;padding:4px 10px;font-size:11.5px" onclick="document.querySelectorAll('.fee-chk').forEach(c => c.checked = false)">Clear</button>
                </div>
            </div>

            <section class="card">
                <header class="card-header" style="min-height:48px;background:#f8fafc">
                    <div style="display:flex;align-items:center;gap:8px">
                        <strong style="font-size:13.5px">Student Fee Ledger</strong>
                        <span class="badge amber">{{ $paidCount }}/{{ $studentFees->count() }} paid</span>
                    </div>
                    <a href="{{ route('erp.index', 'late_fine_rules') }}" class="button secondary" style="min-height:28px;padding:3px 10px;font-size:11.5px">Late Fine Rules</a>
                </header>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th style="width:40px"></th>
                                <th>Fees Type</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Amount</th>
                                <th>Paid</th>
                                <th>Discount</th>
                                <th>Fine</th>
                                <th>Balance</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($studentFees as $f)
                                @php
                                    $isPaid = $f->status === 'Paid';
                                    $fDiscount = (float) ($f->discount_amount ?? 0);
                                    $fNet = \App\Support\FeeDiscountHelper::netPayable($f);
                                    $fPaid = $isPaid ? (float) ($f->paid_amount ?? $fNet) : 0.0;
                                    $fBal = $isPaid ? 0.0 : $fNet;
                                @endphp
                                <tr style="background:{{ $isPaid ? '#dcfce7' : '#fee2e2' }};color:#0f172a">
                                    <td>
                                        @if(!$isPaid)
                                            <input type="checkbox" class="fee-chk" name="fee_ids[]" value="{{ $f->id }}" checked style="width:15px;height:15px">
                                        @else
                                            ✓
                                        @endif
                                    </td>
                                    <td><strong>{{ $f->name }}</strong></td>
                                    <td>{{ \Illuminate\Support\Carbon::parse($f->day)->format('d M, Y') }}</td>
                                    <td><span class="badge {{ $isPaid ? 'green' : 'rose' }}">{{ $isPaid ? 'Paid' : 'Unpaid' }}</span></td>
                                    <td><strong>₹{{ number_format($f->amount, 2) }}</strong></td>
                                    <td>₹{{ number_format($fPaid, 2) }}</td>
                                    <td>₹{{ number_format($fDiscount, 2) }}@if(!empty($f->discount_code)) <small class="badge gray">{{ $f->discount_code }}</small>@endif</td>
                                    <td>₹0.00</td>
                                    <td><strong>₹{{ number_format($fBal, 2) }}</strong></td>
                                    <td>
                                        @if($isPaid && auth()->user()->hasPermission('records.write'))
                                            <button type="button" data-fee-reversal="{{ route('suite.fees.revert', $f->id) }}" class="text-link" style="background:none;border:0;color:#d97706">Revert</button>
                                        @else
                                            <span style="color:var(--muted);font-size:11px">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="10" class="empty">No fee items assigned to this student.</td></tr>
                            @endforelse
                        </tbody>
                        @if($studentFees->isNotEmpty())
                            <tfoot>
                                <tr style="background:#fef9c3;color:#0f172a;font-weight:800">
                                    <td colspan="4">Sub-Total ({{ $studentFees->count() }})</td>
                                    <td>₹{{ number_format($sAssigned, 2) }}</td>
                                    <td style="color:#16a34a">₹{{ number_format($sPaid, 2) }}</td>
                                    <td>₹{{ number_format($sConcession, 2) }}</td>
                                    <td>₹0.00</td>
                                    <td style="color:#dc2626">₹{{ number_format($sBalance, 2) }}</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </section>
        </form>

        <style>
        .fee-student-hero{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(300px,0.95fr);gap:20px;align-items:center}
        .fee-hero-left{display:flex;align-items:flex-start;gap:18px;flex-wrap:wrap}
        .fee-meta-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px 14px}
        .fee-meta-grid small{display:block;font-size:9.5px;font-weight:800;letter-spacing:.05em;color:#64748b;margin-bottom:2px}
        .fee-meta-grid strong{font-size:12.5px;color:var(--ink)}
        .fee-kpi-6{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
        .fkpi{border:1px solid;border-radius:9px;padding:8px 11px}
        .fkpi small{display:block;font-size:9px;font-weight:800;letter-spacing:.05em;color:#64748b;margin-bottom:2px}
        .fkpi strong{font-size:14px;font-weight:800;color:var(--ink)}
        @media(max-width:1020px){.fee-student-hero{grid-template-columns:1fr}}
        @media(max-width:600px){.fee-meta-grid{grid-template-columns:repeat(2,1fr)}}
        </style>
    @else
        <section class="card" style="margin-bottom:16px">
            <header class="card-header" style="min-height:50px"><div><h2>Filter Students with Due Fees</h2></div></header>
            <form method="get" action="{{ route('suite.fees.workspace') }}" class="record-filters">
                <input type="hidden" name="tab" value="collect">
                <select name="student_id" onchange="if(this.value) this.form.submit()">
                    <option value="">Quick open any student...</option>
                    @foreach($students as $stOpt)
                        <option value="{{ $stOpt->id }}">{{ $stOpt->name }} ({{ $stOpt->admission }})</option>
                    @endforeach
                </select>
                <select name="class_id">
                    <option value="">All Classes</option>
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}" @selected(request('class_id') == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Type name or admission no..." style="min-width:240px">
                <button type="submit" class="button" style="background:#4f46e5;color:#fff">Filter</button>
                <a href="{{ route('suite.fees.workspace', ['tab' => 'collect']) }}" class="button secondary">Clear</a>
            </form>
        </section>

        <section class="card">
            <header class="card-header" style="min-height:52px"><div><h2>Students with Due Fees</h2></div></header>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Admission No</th><th>Student Name</th><th>Class</th><th>Total Due Amount</th><th>Action</th></tr></thead>
                    <tbody>
                        @forelse($studentsWithDue as $st)
                            <tr>
                                <td>{{ $st->admission }}</td>
                                <td><strong>{{ $st->name ?? $st->student_name }}</strong></td>
                                <td>{{ $st->class_name ?? 'N/A' }}</td>
                                <td style="color:#dc2626;font-weight:700">₹{{ number_format($st->due_total, 2) }}</td>
                                <td><a href="{{ route('suite.fees.workspace', ['tab' => 'collect', 'student_id' => $st->student_id]) }}" class="button" style="background:#4f46e5;color:#fff;min-height:32px;padding:5px 12px;font-size:12px">View &amp; Collect</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty">No students with pending dues.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif

@elseif(in_array($tab, ['assign', 'carry-forward'], true))
    @include('suite.fees._assign')

@elseif($tab === 'due')
    @php
        $paidPctDue = $dueDemandTotal > 0 ? round(($duePaidSoFar / $dueDemandTotal) * 100, 1) : 0;
        $outPctDue = $dueDemandTotal > 0 ? round(($dueStillOutstanding / $dueDemandTotal) * 100, 1) : 0;
        $defaultFine = (float) ($lateFineRules->first()->fine_amount ?? 0);
    @endphp
    <h2 style="margin:0 0 12px;font-size:19px">Search Due Fees Report</h2>

    <section class="card card-body" style="margin-bottom:14px">
        <form method="get" action="{{ route('suite.fees.workspace') }}">
            <input type="hidden" name="tab" value="due">
            <div class="form-grid" style="grid-template-columns:1fr 1fr auto;align-items:end;gap:12px">
                <label>CLASS
                    <select name="class_id">
                        <option value="">— Select Class —</option>
                        @foreach($classes as $c)
                            <option value="{{ $c->id }}" @selected(request('class_id') == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>FILTER DUE DATE
                    <select name="due_filter">
                        <option value="all" @selected(request('due_filter', 'all') === 'all')>Full Due (All Time)</option>
                        <option value="overdue" @selected(request('due_filter') === 'overdue')>Overdue (Before Today)</option>
                        <option value="month" @selected(request('due_filter') === 'month')>Due This Month</option>
                        <option value="week" @selected(request('due_filter') === 'week')>Due Within 7 Days</option>
                    </select>
                </label>
                <button type="submit" class="button" style="background:#4f46e5;color:#fff;min-height:40px;padding:0 20px"><x-erp-icon name="search"/> Search</button>
            </div>
            <label style="display:inline-flex;align-items:center;gap:9px;margin-top:12px;cursor:pointer;font-size:12px">
                <input type="checkbox" class="erp-switch" name="show_fines" value="1" id="toggle-late-fines" @checked(request()->boolean('show_fines'))>
                <strong>SHOW LATE FINES</strong>
                <span style="color:var(--muted)">Late fine still to pay today, from your Late Fine Rules. Shown beside the due amount, never added to it.</span>
            </label>
        </form>
    </section>

    <div style="background:#eef2ff;border:1px solid #c7d2fe;color:#3730a3;border-radius:10px;padding:10px 14px;font-size:12px;margin-bottom:14px">
        <strong>ⓘ These totals cover only the students listed below</strong> — the ones who still owe. Students who have already cleared their fees are not counted here, so this page reads lower than the Fees Dashboard.
    </div>

    <div class="due-kpi-5">
        <div class="due-kpi" style="background:linear-gradient(135deg,#3b82f6,#2563eb)">
            <div><span>STUDENTS WITH DUES</span><strong>{{ $studentsWithDue->count() }}</strong></div>
            <x-erp-icon name="users"/>
        </div>
        <div class="due-kpi" style="background:linear-gradient(135deg,#06b6d4,#0891b2)">
            <div><span>DEMAND FROM THEM</span><strong>₹{{ number_format($dueDemandTotal, 2) }}</strong></div>
            <x-erp-icon name="file"/>
        </div>
        <div class="due-kpi" style="background:linear-gradient(135deg,#22c55e,#16a34a)">
            <div><span>PAID SO FAR <small>({{ $paidPctDue }}%)</small></span><strong>₹{{ number_format($duePaidSoFar, 2) }}</strong></div>
            <x-erp-icon name="wallet"/>
        </div>
        <div class="due-kpi" style="background:linear-gradient(135deg,#8b5cf6,#6d28d9)">
            <div><span>DISCOUNT GIVEN</span><strong>₹{{ number_format($dueDiscountTotal ?? 0, 2) }}</strong></div>
            <x-erp-icon name="badge"/>
        </div>
        <div class="due-kpi" style="background:linear-gradient(135deg,#ef4444,#dc2626)">
            <div><span>STILL OUTSTANDING <small>({{ $outPctDue }}%)</small></span><strong>₹{{ number_format($dueStillOutstanding, 2) }}</strong></div>
            <x-erp-icon name="alert"/>
        </div>
    </div>

    <section class="card">
        <header class="card-header" style="min-height:48px;background:#f8fafc">
            <div style="display:flex;align-items:center;gap:8px">
                <x-erp-icon name="file" style="color:#4f46e5;width:16px;height:16px"/>
                <h2 style="font-size:14.5px">Due Fees List</h2>
            </div>
        </header>
        <x-erp-datatable-toolbar table-id="due-table" placeholder="Search students..." :initial-search="request('q', '')" />
        <div class="table-wrap">
            <table id="due-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Admission No</th>
                        <th>Student Name</th>
                        <th>Parent Name</th>
                        <th>Fee Groups</th>
                        <th>Due Date</th>
                        <th>Total Amount</th>
                        <th>Paid Amount</th>
                        <th>Discount</th>
                        <th>Due Amount</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($studentsWithDue as $idx => $st)
                        <tr class="due-row" data-due-search="{{ strtolower($st->student_name.' '.$st->admission.' '.($st->guardian ?? '')) }}">
                            <td>{{ $idx + 1 }}</td>
                            <td>{{ $st->admission }}</td>
                            <td>
                                @if(auth()->user()->hasPermission('module.students'))
                                    <a class="text-link" href="{{ route('suite.students.profile', $st->student_id) }}">{{ $st->student_name }}</a>
                                @else
                                    <strong>{{ $st->student_name }}</strong>
                                @endif
                            </td>
                            <td>{{ $st->guardian ?? '—' }}</td>
                            <td>{{ $st->fee_groups_count }} fee {{ Str::plural('group', $st->fee_groups_count) }}</td>
                            <td style="white-space:nowrap">
                                {{ $st->min_due ? \Illuminate\Support\Carbon::parse($st->min_due)->format('d M Y') : '—' }}
                                @if($st->max_due && $st->max_due !== $st->min_due)
                                    – {{ \Illuminate\Support\Carbon::parse($st->max_due)->format('d M Y') }}
                                @endif
                            </td>
                            <td>₹{{ number_format($st->total_amount, 2) }}</td>
                            <td>₹{{ number_format($st->paid_amount, 2) }}</td>
                            <td>₹{{ number_format($st->discount_amount ?? 0, 2) }}</td>
                            <td style="color:#dc2626;font-weight:800;white-space:nowrap">
                                ₹{{ number_format($st->due_total, 2) }}
                                <small class="late-fine-tag" @if(!request()->boolean('show_fines')) hidden @endif style="display:block;color:#d97706;font-weight:600">+ ₹{{ number_format($defaultFine, 2) }} fine</small>
                            </td>
                            <td style="white-space:nowrap">
                                <div class="row-actions" style="gap:5px">
                                    @if($canWriteFees)
                                        <a class="button" style="background:#16a34a;color:#fff;min-height:28px;padding:3px 9px;font-size:11px" href="{{ route('suite.fees.workspace', ['tab' => 'collect', 'student_id' => $st->student_id]) }}">Collect</a>
                                        @if($st->phone)
                                            <a class="button secondary" style="min-height:28px;padding:3px 9px;font-size:11px;color:#16a34a;border-color:#bbf7d0" href="https://wa.me/{{ preg_replace('/\D+/', '', $st->phone) }}?text={{ urlencode('Fee Reminder: ₹'.number_format($st->due_total, 2).' due for '.$st->student_name.' ('.$st->admission.').') }}" target="_blank" rel="noopener">Send</a>
                                        @endif
                                    @else
                                        <span class="badge amber">Due</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="empty">No students with pending dues match your filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <script>
    document.getElementById('due-table-search')?.addEventListener('input', (e) => {
        const q = e.target.value.trim().toLowerCase();
        document.querySelectorAll('.due-row').forEach(r => {
            r.hidden = q !== '' && !r.dataset.dueSearch.includes(q);
        });
    });
    document.getElementById('toggle-late-fines')?.addEventListener('change', (e) => {
        document.querySelectorAll('.late-fine-tag').forEach(el => el.hidden = !e.target.checked);
    });
    </script>

@elseif(in_array($tab, ['transactions', 'online', 'challans'], true))
    @include('suite.fees._transactions')

@elseif(in_array($tab, ['groups', 'discounts', 'types'], true))
    @include('suite.fees._catalog')

@elseif(in_array($tab, ['due-slip', 'due-history', 'audit', 'import', 'late-fines'], true))
    @include('suite.fees._slips_audit')
@endif

@if(auth()->user()->hasPermission('records.write') && in_array($tab, ['collect', 'transactions', 'online'], true))
    <dialog id="fee-reversal-dialog" class="card" aria-labelledby="fee-reversal-title" style="width:min(420px, calc(100% - 32px));padding:0">
        <form method="post">
            @csrf
            <header class="card-header"><h2 id="fee-reversal-title">Reverse fee payment</h2></header>
            <div class="card-body">
                <label style="display:grid;gap:6px">
                    Reason
                    <textarea name="reason" rows="3" maxlength="255" required autofocus></textarea>
                </label>
                <div class="row-actions" style="margin-top:12px;justify-content:flex-end">
                    <button type="button" class="button secondary" data-fee-reversal-cancel>Cancel</button>
                    <button type="submit" class="button primary">Reverse payment</button>
                </div>
            </div>
        </form>
    </dialog>
@endif
<style>
.due-kpi-5{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px;margin-bottom:16px}
.due-kpi{border-radius:11px;padding:14px 16px;color:#fff;display:flex;align-items:center;justify-content:space-between;gap:10px;box-shadow:0 6px 16px rgba(15,23,42,.10)}
.due-kpi span{display:block;font-size:9.5px;font-weight:800;letter-spacing:.05em;opacity:.92;margin-bottom:4px}
.due-kpi strong{display:block;font-size:18px;font-weight:800;letter-spacing:-.02em}
.due-kpi .icon{width:28px;height:28px;opacity:.32;flex:none}
@media(max-width:1180px){.due-kpi-5{grid-template-columns:repeat(2,1fr)}}
@media(max-width:560px){.due-kpi-5{grid-template-columns:1fr}}
</style>
@endsection

