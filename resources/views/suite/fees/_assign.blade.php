@if($tab === 'assign')
    @php
        $haveFeesCount = $assignStudents->filter(fn ($s) => ($assignStats->get($s->id)->items_count ?? 0) > 0)->count();
        $noFeesCount = $assignStudents->count() - $haveFeesCount;
        $clsBilled = (float) $assignStudents->sum(fn ($s) => (float) ($assignStats->get($s->id)->billed ?? 0));
        $clsPaid = (float) $assignStudents->sum(fn ($s) => (float) ($assignStats->get($s->id)->paid ?? 0));
        $clsDue = (float) $assignStudents->sum(fn ($s) => (float) ($assignStats->get($s->id)->due ?? 0));
    @endphp

    <div class="page-heading" style="margin-bottom:14px;align-items:center">
        <div><h2 style="margin:0;font-size:20px;font-weight:700;color:#0f172a">Manage Fee Assignments</h2></div>
        <div class="heading-actions" style="gap:8px">
            <button type="button" class="button secondary" onclick="document.getElementById('force-unassign-log-modal').classList.add('open')">
                <x-erp-icon name="history"/> Force Unassign Log
            </button>
            <button type="button" class="button secondary" onclick="document.getElementById('how-assignments-work-modal').classList.add('open')">
                <x-erp-icon name="info"/> How Assignments Work
            </button>
        </div>
    </div>

    <section class="card card-body" style="margin-bottom:14px">
        <form method="get" action="{{ route('suite.fees.workspace') }}" class="form-grid" style="grid-template-columns:1.2fr 1.1fr 1.2fr auto auto;align-items:end;gap:12px">
            <input type="hidden" name="tab" value="assign">
            <label style="font-size:11px;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:.03em">CLASS
                <select name="class_id" style="margin-top:4px">
                    @forelse($classes as $c)
                        <option value="{{ $c->id }}" @selected($assignClassId == $c->id)>{{ $c->name }}</option>
                    @empty
                        <option value="">No classes available</option>
                    @endforelse
                </select>
            </label>
            <label style="font-size:11px;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:.03em">FEE STATUS
                <select name="fee_status" style="margin-top:4px">
                    <option value="all" @selected(($assignFeeStatus ?? 'all') === 'all')>All Students</option>
                    <option value="has_fees" @selected(($assignFeeStatus ?? 'all') === 'has_fees')>Has fees assigned</option>
                    <option value="no_fees" @selected(($assignFeeStatus ?? 'all') === 'no_fees')>No fees yet</option>
                </select>
            </label>
            <label style="font-size:11px;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:.03em">SEARCH STUDENT
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Name or admission..." style="margin-top:4px">
            </label>
            <button type="submit" class="button" style="background:#4f46e5;color:#fff;min-height:40px;padding:0 20px">
                <x-erp-icon name="search"/> Retrieve
            </button>
            @if(($assignFeeStatus ?? 'all') !== 'all' || request()->filled('q'))
                <a href="{{ route('suite.fees.workspace', ['tab' => 'assign', 'class_id' => $assignClassId]) }}" class="button secondary" style="min-height:40px">Clear</a>
            @endif
        </form>
    </section>

    <div class="due-kpi-5" style="grid-template-columns:repeat(6,minmax(0,1fr));margin-bottom:16px">
        <div class="due-kpi" style="background:linear-gradient(135deg,#3b82f6,#2563eb)">
            <div><span>STUDENTS</span><strong>{{ $assignStudents->count() }}</strong></div>
            <span style="opacity:.35"><x-erp-icon name="users"/></span>
        </div>
        <div class="due-kpi" style="background:linear-gradient(135deg,#22c55e,#16a34a)">
            <div><span>HAVE FEES</span><strong>{{ $haveFeesCount }}</strong></div>
            <span style="opacity:.35"><x-erp-icon name="check"/></span>
        </div>
        <div class="due-kpi" style="background:linear-gradient(135deg,#64748b,#475569)">
            <div><span>NO FEES YET</span><strong>{{ $noFeesCount }}</strong></div>
            <span style="opacity:.35"><x-erp-icon name="users"/></span>
        </div>
        <div class="due-kpi" style="background:linear-gradient(135deg,#06b6d4,#0891b2)">
            <div><span>TOTAL BILLED</span><strong>₹{{ number_format($clsBilled, 0) }}</strong></div>
            <span style="opacity:.35"><x-erp-icon name="receipt"/></span>
        </div>
        <div class="due-kpi" style="background:linear-gradient(135deg,#8b5cf6,#6d28d9)">
            <div><span>COLLECTED</span><strong>₹{{ number_format($clsPaid, 0) }}</strong></div>
            <span style="opacity:.35"><x-erp-icon name="fees"/></span>
        </div>
        <div class="due-kpi" style="background:linear-gradient(135deg,#ef4444,#dc2626)">
            <div><span>OUTSTANDING</span><strong>₹{{ number_format($clsDue, 0) }}</strong></div>
            <span style="opacity:.35"><x-erp-icon name="warning"/></span>
        </div>
    </div>

    <form id="assign-fees-form" method="post" action="{{ route('suite.fees.assign') }}" data-assign-url="{{ route('suite.fees.assign') }}" data-unassign-url="{{ route('suite.fees.unassign') }}">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
        <input type="hidden" name="class_id" value="{{ $assignClassId }}">
        <input type="hidden" name="name" id="assign-final-name" value="">

        <section class="card" style="margin-bottom:14px">
            <header class="card-header" style="min-height:50px">
                <div style="display:flex;align-items:center;gap:8px">
                    <x-erp-icon name="users"/>
                    <h2 style="margin:0;font-size:15px">Manage Students (Total: {{ $assignStudents->count() }})</h2>
                </div>
                <div class="row-actions" style="gap:6px">
                    <button type="button" id="btn-assign-mode" class="button" style="background:#16a34a;color:#fff;min-height:32px;font-size:12px;padding:0 12px" onclick="setAssignMode('assign')">
                        + Assign Mode
                    </button>
                    <button type="button" id="btn-unassign-mode" class="button secondary" style="min-height:32px;font-size:12px;padding:0 12px;color:#dc2626;border-color:#fecaca" onclick="setAssignMode('unassign')">
                        <x-erp-icon name="trash"/> Unassign Mode
                    </button>
                </div>
            </header>
            <div class="card-body">
                <div class="form-grid" style="grid-template-columns:1fr 1fr;gap:18px;align-items:start">
                    <div>
                        <label style="font-size:12px;font-weight:700;color:#1e293b">Fee Group <span style="color:#dc2626">*</span>
                            <select id="assign-fee-group-select" style="margin-top:6px" onchange="handleFeeGroupChange(this)">
                                <option value="">-- Select Fee Group --</option>
                                @foreach($feeTypesSummary as $ft)
                                    @php $avgAmt = $ft->item_count > 0 ? round($ft->total_amount / $ft->item_count, 2) : 0; @endphp
                                    <option value="{{ $ft->name }}" data-amount="{{ $avgAmt }}">{{ $ft->name }} (₹{{ number_format($avgAmt, 0) }})</option>
                                @endforeach
                                <option value="__custom__">+ Custom Fee Group...</option>
                            </select>
                        </label>
                        <div id="assign-custom-group-wrap" style="display:none;margin-top:8px">
                            <input type="text" id="assign-custom-name" placeholder="Enter Fee Group / Head name (e.g. Tuition Fee Q3)" oninput="syncAssignFinalName()">
                        </div>
                        <div id="assign-amount-wrap" style="margin-top:8px">
                            <label style="font-size:11.5px;font-weight:600;color:#475569">Amount (₹) <span style="color:#dc2626">*</span>
                                <input type="number" step="0.01" min="1" name="amount" id="assign-amount-input" required placeholder="5000" style="margin-top:4px">
                            </label>
                        </div>
                    </div>
                    <div id="assign-demand-date-wrap">
                        <label style="font-size:12px;font-weight:700;color:#1e293b">Demand Date <span style="color:#0891b2;font-weight:600">(Show To Parents On)</span>
                            <input type="date" name="day" id="assign-day-input" required value="{{ now()->toDateString() }}" style="margin-top:6px">
                        </label>
                        <div style="margin-top:6px;font-size:11.5px;color:#64748b;display:flex;align-items:center;gap:5px">
                            <span style="display:inline-flex;align-items:center;justify-content:center;width:15px;height:15px;border-radius:50%;background:#64748b;color:#fff;font-size:10px;font-weight:700">i</span>
                            <span>If set into the future, parents will not see this fee until this exact date arrives.</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="card">
            <header class="card-header" style="min-height:48px">
                <div style="display:flex;align-items:center;gap:8px">
                    <x-erp-icon name="list"/>
                    <h2 style="margin:0;font-size:15px">Students</h2>
                </div>
            </header>

            <div class="dt-toolbar" data-dt-toolbar data-dt-table="assign-students-table" style="padding:12px 18px;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;gap:12px">
                <div style="display:flex;align-items:center;gap:8px;font-size:12.5px;color:#475569">
                    <span>Show</span>
                    <select data-dt-length style="width:auto;min-height:32px;padding:4px 8px">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50" selected>50</option>
                        <option value="100">100</option>
                    </select>
                </div>
                <div>
                    <input type="search" data-dt-search placeholder="Search..." style="min-height:34px;min-width:220px;padding:5px 10px;border:1px solid var(--line);border-radius:8px;font-size:12.5px">
                </div>
            </div>

            <div class="table-wrap">
                <table id="assign-students-table">
                    <thead>
                        <tr>
                            <th style="width:38px"><input type="checkbox" id="assign-check-all" style="width:15px;height:15px" onchange="document.querySelectorAll('.assign-chk').forEach(c => { const row = c.closest('tr'); if (!row || !row.hidden) c.checked = this.checked; })"></th>
                            <th>ADMISSION NO</th>
                            <th>ROLL NO</th>
                            <th>STUDENT NAME</th>
                            <th>FEE GROUPS ASSIGNED <button type="button" id="btn-expand-all-groups" onclick="toggleAllFeeGroups()" style="background:none;border:none;color:#4f46e5;font-size:11px;font-weight:700;cursor:pointer;margin-left:4px;padding:0">Expand all</button></th>
                            <th>BILLED</th>
                            <th>PAID</th>
                            <th>DUE</th>
                            <th>PAY STATUS</th>
                            <th>FOR THIS GROUP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($assignStudents as $idx => $st)
                            @php
                                $sStat = $assignStats->get($st->id);
                                $billed = (float) ($sStat->billed ?? 0);
                                $paid = (float) ($sStat->paid ?? 0);
                                $due = (float) ($sStat->due ?? 0);
                                $stFees = $assignStudentFees->get($st->id, collect());
                                $groupCount = $stFees->count();
                                $groupNamesJson = $stFees->map(fn ($f) => ['name' => $f->name, 'status' => $f->status])->values()->toJson();
                            @endphp
                            <tr class="assign-student-row" data-student-id="{{ $st->id }}" data-groups='{{ $groupNamesJson }}'>
                                <td><input type="checkbox" class="assign-chk" name="student_ids[]" value="{{ $st->id }}" style="width:15px;height:15px"></td>
                                <td style="font-size:12px;color:#475569">{{ $st->admission }}</td>
                                <td style="font-size:12px;color:#475569">{{ $st->roll_no ?? ($idx + 1) }}</td>
                                <td>
                                    @if(auth()->user()->hasPermission('module.students'))
                                        <a class="text-link" style="font-weight:600;color:#1e293b" href="{{ route('suite.students.profile', $st->id) }}">{{ $st->name }}</a>
                                    @else
                                        <strong style="color:#1e293b">{{ $st->name }}</strong>
                                    @endif
                                </td>
                                <td>
                                    <button type="button" onclick="toggleStudentGroups({{ $st->id }})" style="display:inline-flex;align-items:center;gap:4px;background:#f1f5f9;border:1px solid #e2e8f0;border-radius:6px;padding:3px 9px;font-size:11px;font-weight:700;color:#1e293b;cursor:pointer">
                                        <span>›</span> {{ $groupCount }} {{ $groupCount === 1 ? 'GROUP' : 'GROUPS' }}
                                    </button>
                                </td>
                                <td style="font-weight:600">₹{{ number_format($billed, 0) }}</td>
                                <td style="color:#475569">₹{{ number_format($paid, 0) }}</td>
                                <td style="color:{{ $due > 0 ? '#dc2626' : '#94a3b8' }};font-weight:{{ $due > 0 ? '700' : '500' }}">₹{{ number_format($due, 0) }}</td>
                                <td>
                                    @if($billed == 0)
                                        <span class="badge gray">No Fees</span>
                                    @elseif($due == 0)
                                        <span class="badge green">Paid</span>
                                    @elseif($paid > 0)
                                        <span class="badge amber">Partial</span>
                                    @else
                                        <span class="badge rose">Unpaid</span>
                                    @endif
                                </td>
                                <td class="for-this-group-cell" style="font-size:12px;color:#94a3b8">Pick a group</td>
                            </tr>
                            <tr class="assign-group-detail-row" id="student-groups-{{ $st->id }}" style="display:none;background:#f8fafc">
                                <td colspan="10" style="padding:10px 18px 12px 54px">
                                    @if($stFees->isEmpty())
                                        <span style="font-size:12px;color:#64748b">No fee groups assigned to {{ $st->name }} yet.</span>
                                    @else
                                        <div style="display:flex;flex-wrap:wrap;gap:8px">
                                            @foreach($stFees as $sf)
                                                @php $sfAmt = $sf->status === 'Paid' ? (float) ($sf->paid_amount ?? \App\Support\FeeDiscountHelper::netPayable($sf)) : \App\Support\FeeDiscountHelper::netPayable($sf); @endphp
                                                <div style="background:#fff;border:1px solid #e2e8f0;border-radius:7px;padding:6px 10px;font-size:11.5px;display:inline-flex;align-items:center;gap:8px">
                                                    <strong>{{ $sf->name }}</strong>
                                                    <span>₹{{ number_format($sfAmt, 0) }}</span>
                                                    <span style="color:#64748b">{{ \Carbon\Carbon::parse($sf->day)->format('d M, Y') }}</span>
                                                    <span class="badge {{ $sf->status === 'Paid' ? 'green' : 'amber' }}" style="font-size:10px">{{ $sf->status }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="empty">No students in this class matching the selected filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @if($assignStudents->isNotEmpty() && auth()->user()->hasPermission('records.write'))
            <div style="margin-top:14px;display:flex;justify-content:flex-end">
                <button type="submit" id="assign-submit-btn" class="button" style="background:#16a34a;color:#fff;min-height:42px;padding:0 22px;font-weight:700;box-shadow:0 4px 12px rgba(22,163,74,.25)">
                    <x-erp-icon name="receipt"/> <span id="assign-submit-label">Assign Fees Now</span>
                </button>
            </div>
        @endif
    </form>

    {{-- Force Unassign Log Modal --}}
    <div id="force-unassign-log-modal" class="modal-backdrop">
        <div class="modal-panel" style="max-width:640px">
            <header class="modal-header">
                <h3>Force Unassign & Revert Log</h3>
                <button type="button" class="icon-button" onclick="this.closest('.modal-backdrop').classList.remove('open')">✕</button>
            </header>
            <div class="modal-body">
                @if($assignUnassignLogs->isEmpty())
                    <p style="margin:0;color:#64748b;font-size:13px">No unassign or revert activity recorded yet.</p>
                @else
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Actor</th><th>Event</th><th>When</th></tr></thead>
                            <tbody>
                                @foreach($assignUnassignLogs as $log)
                                    <tr>
                                        <td><strong>{{ $log->actor }}</strong></td>
                                        <td>{{ $log->event }}</td>
                                        <td style="font-size:12px;color:#64748b">{{ \Carbon\Carbon::parse($log->created_at)->diffForHumans() }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- How Assignments Work Modal --}}
    <div id="how-assignments-work-modal" class="modal-backdrop">
        <div class="modal-panel" style="max-width:540px">
            <header class="modal-header">
                <h3>How Fee Assignments Work</h3>
                <button type="button" class="icon-button" onclick="this.closest('.modal-backdrop').classList.remove('open')">✕</button>
            </header>
            <div class="modal-body" style="display:grid;gap:10px;font-size:13px;color:#334155;line-height:1.55">
                <div><strong>1. Filter &amp; Retrieve:</strong> Select a Class and optionally filter by Fee Status to inspect who already has fees assigned vs who does not.</div>
                <div><strong>2. Assign Mode:</strong> Choose an existing Fee Group (or enter a custom Fee Group), set the Amount and Demand Date, tick the target students, and click <strong>Assign Fees Now</strong>.</div>
                <div><strong>3. Unassign Mode:</strong> Switch to Unassign Mode, pick a Fee Group, select students, and remove pending unpaid fee items. Already-paid items are automatically protected.</div>
                <div><strong>4. Demand Date:</strong> Setting a future Demand Date schedules when the fee becomes visible to parents.</div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var currentMode = 'assign';
            var allExpanded = false;

            window.setAssignMode = function (mode) {
                currentMode = mode;
                var form = document.getElementById('assign-fees-form');
                var btnAssign = document.getElementById('btn-assign-mode');
                var btnUnassign = document.getElementById('btn-unassign-mode');
                var submitBtn = document.getElementById('assign-submit-btn');
                var amtWrap = document.getElementById('assign-amount-wrap');
                var amtInput = document.getElementById('assign-amount-input');
                var dayWrap = document.getElementById('assign-demand-date-wrap');
                var dayInput = document.getElementById('assign-day-input');

                if (mode === 'unassign') {
                    form.action = form.dataset.unassignUrl;
                    btnAssign.className = 'button secondary';
                    btnAssign.style.cssText = 'min-height:32px;font-size:12px;padding:0 12px';
                    btnUnassign.className = 'button';
                    btnUnassign.style.cssText = 'background:#dc2626;color:#fff;min-height:32px;font-size:12px;padding:0 12px';
                    if (amtWrap) amtWrap.style.display = 'none';
                    if (amtInput) amtInput.required = false;
                    if (dayWrap) dayWrap.style.opacity = '0.45';
                    if (dayInput) { dayInput.required = false; dayInput.disabled = true; }
                    if (submitBtn) {
                        submitBtn.style.background = '#dc2626';
                        submitBtn.style.boxShadow = '0 4px 12px rgba(220,38,38,.25)';
                        var lbl = document.getElementById('assign-submit-label');
                        if (lbl) lbl.textContent = 'Unassign Selected Fees';
                    }
                } else {
                    form.action = form.dataset.assignUrl;
                    btnAssign.className = 'button';
                    btnAssign.style.cssText = 'background:#16a34a;color:#fff;min-height:32px;font-size:12px;padding:0 12px';
                    btnUnassign.className = 'button secondary';
                    btnUnassign.style.cssText = 'min-height:32px;font-size:12px;padding:0 12px;color:#dc2626;border-color:#fecaca';
                    if (amtWrap) amtWrap.style.display = 'block';
                    if (amtInput) amtInput.required = true;
                    if (dayWrap) dayWrap.style.opacity = '1';
                    if (dayInput) { dayInput.required = true; dayInput.disabled = false; }
                    if (submitBtn) {
                        submitBtn.style.background = '#16a34a';
                        submitBtn.style.boxShadow = '0 4px 12px rgba(22,163,74,.25)';
                        var lbl = document.getElementById('assign-submit-label');
                        if (lbl) lbl.textContent = 'Assign Fees Now';
                    }
                }
            };

            window.handleFeeGroupChange = function (sel) {
                var customWrap = document.getElementById('assign-custom-group-wrap');
                var amtInput = document.getElementById('assign-amount-input');
                var opt = sel.options[sel.selectedIndex];
                if (sel.value === '__custom__') {
                    customWrap.style.display = 'block';
                } else {
                    customWrap.style.display = 'none';
                    if (opt && opt.dataset.amount && Number(opt.dataset.amount) > 0 && amtInput) {
                        amtInput.value = opt.dataset.amount;
                    }
                }
                window.syncAssignFinalName();
            };

            window.syncAssignFinalName = function () {
                var sel = document.getElementById('assign-fee-group-select');
                var custom = document.getElementById('assign-custom-name');
                var finalInput = document.getElementById('assign-final-name');
                var groupName = sel.value === '__custom__' ? (custom.value || '').trim() : sel.value;
                finalInput.value = groupName;

                document.querySelectorAll('.assign-student-row').forEach(function (row) {
                    var cell = row.querySelector('.for-this-group-cell');
                    if (!cell) return;
                    if (!groupName) {
                        cell.innerHTML = '<span style="color:#94a3b8">Pick a group</span>';
                        return;
                    }
                    var groups = [];
                    try { groups = JSON.parse(row.dataset.groups || '[]'); } catch (e) {}
                    var matches = groups.filter(function (g) { return g.name === groupName; });
                    if (!matches.length) {
                        cell.innerHTML = '<span class="badge gray" style="font-size:10.5px">Not Assigned</span>';
                    } else if (matches.some(function (g) { return g.status === 'Pending'; })) {
                        cell.innerHTML = '<span class="badge amber" style="font-size:10.5px">Assigned (Due)</span>';
                    } else {
                        cell.innerHTML = '<span class="badge green" style="font-size:10.5px">Assigned (Paid)</span>';
                    }
                });
            };

            window.toggleStudentGroups = function (id) {
                var row = document.getElementById('student-groups-' + id);
                if (!row) return;
                row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
            };

            window.toggleAllFeeGroups = function () {
                allExpanded = !allExpanded;
                document.querySelectorAll('.assign-group-detail-row').forEach(function (r) {
                    r.style.display = allExpanded ? 'table-row' : 'none';
                });
                var btn = document.getElementById('btn-expand-all-groups');
                if (btn) btn.textContent = allExpanded ? 'Collapse all' : 'Expand all';
            };

            var assignForm = document.getElementById('assign-fees-form');
            if (assignForm) {
                assignForm.addEventListener('submit', function (e) {
                    window.syncAssignFinalName();
                    var finalVal = document.getElementById('assign-final-name').value.trim();
                    if (!finalVal) {
                        e.preventDefault();
                        alert('Please select or enter a Fee Group first.');
                        return false;
                    }
                    var checked = document.querySelectorAll('.assign-chk:checked').length;
                    if (checked === 0) {
                        e.preventDefault();
                        alert('Please select at least one student.');
                        return false;
                    }
                    if (currentMode === 'unassign') {
                        if (!confirm('Unassign pending "' + finalVal + '" fees from ' + checked + ' selected student(s)? Already-paid items will be protected.')) {
                            e.preventDefault();
                            return false;
                        }
                    }
                });
            }
        })();
    </script>

@elseif($tab === 'carry-forward')
    @php
        $cfFeeGroups = $feeTypesSummary->pluck('name')->values();
        $defaultCfGroup = $cfFeeGroups->first() ?? 'Previous Year Dues';
        $selectedCfGroup = trim((string) request('fee_group', $defaultCfGroup));
        if ($selectedCfGroup === '') $selectedCfGroup = $defaultCfGroup;
        $groupDueDate = now('Asia/Kolkata')->format('d/m/Y');
    @endphp

    <h2 style="margin:0 0 14px;font-size:21px;font-weight:700;color:#0f172a">Bulk Fee Entry / Carry Forward</h2>

    <section class="card card-body" style="margin-bottom:14px">
        <form method="get" action="{{ route('suite.fees.workspace') }}" class="form-grid" style="grid-template-columns:1.1fr 1.2fr 1.2fr auto auto;align-items:end;gap:12px">
            <input type="hidden" name="tab" value="carry-forward">
            <label style="font-size:11px;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:.03em">CLASS <span style="color:#dc2626">*</span>
                <select name="class_id" style="margin-top:4px">
                    @forelse($classes as $c)
                        <option value="{{ $c->id }}" @selected($assignClassId == $c->id)>{{ $c->name }}</option>
                    @empty
                        <option value="">No classes available</option>
                    @endforelse
                </select>
            </label>
            <label style="font-size:11px;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:.03em">FEE GROUP <span style="color:#dc2626">*</span>
                <select name="fee_group" style="margin-top:4px">
                    @foreach($cfFeeGroups as $fg)
                        <option value="{{ $fg }}" @selected($selectedCfGroup === $fg)>{{ $fg }}</option>
                    @endforeach
                    @if(!$cfFeeGroups->contains('Previous Year Dues'))
                        <option value="Previous Year Dues" @selected($selectedCfGroup === 'Previous Year Dues')>Previous Year Dues</option>
                    @endif
                </select>
            </label>
            <label style="font-size:11px;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:.03em">SEARCH STUDENT
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Name or admission..." style="margin-top:4px">
            </label>
            <button type="submit" class="button" style="background:#4f46e5;color:#fff;min-height:40px;padding:0 18px;font-size:12.5px">
                <x-erp-icon name="search"/> Load
            </button>
            @if(request()->filled('q'))
                <a href="{{ route('suite.fees.workspace', ['tab' => 'carry-forward', 'class_id' => $assignClassId, 'fee_group' => $selectedCfGroup]) }}" class="button secondary" style="min-height:40px">Clear</a>
            @endif
        </form>
    </section>

    <form method="post" action="{{ route('suite.fees.carry-forward') }}">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
        <input type="hidden" name="class_id" value="{{ $assignClassId }}">
        <input type="hidden" name="name" value="{{ $selectedCfGroup }}">

        <section class="card">
            <header class="card-header" style="min-height:50px">
                <div style="display:flex;align-items:center;gap:8px">
                    <x-erp-icon name="fees"/>
                    <h2 style="margin:0;font-size:15px">{{ $selectedCfGroup }}</h2>
                </div>
                <span style="background:#fee2e2;color:#b91c1c;border-radius:6px;padding:4px 10px;font-size:11.5px;font-weight:700">
                    Group Due Date: {{ $groupDueDate }}
                </span>
            </header>

            <div class="card-body" style="border-bottom:1px solid var(--line);background:#f8fafc;padding:12px 18px">
                <div style="display:flex;flex-wrap:wrap;align-items:center;gap:16px">
                    <div style="min-width:250px">
                        <label style="font-size:11.5px;font-weight:700;color:#1e293b;display:block">Due date for new balances
                            <input type="date" name="day" required value="{{ now('Asia/Kolkata')->toDateString() }}" style="margin-top:4px">
                        </label>
                    </div>
                    <div style="flex:1;min-width:260px;font-size:12px;color:#475569;line-height:1.5;padding-top:14px">
                        Carried-forward balances are money that is already owed, so they are due from <strong>today</strong> by default. A later date hides them from <strong>Due Now</strong>, Top Defaulters and fee reminders until that date. Balances already saved keep their own date.
                    </div>
                </div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th style="width:48px">#</th>
                            <th>STUDENT NAME</th>
                            <th>ADMISSION NO</th>
                            <th>GUARDIAN</th>
                            <th style="text-align:right">EXISTING DUE</th>
                            <th style="text-align:right">{{ strtoupper($selectedCfGroup) }} (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($assignStudents as $idx => $st)
                            @php $existingDue = (float) ($assignStats->get($st->id)->due ?? 0); @endphp
                            <tr>
                                <td style="color:#64748b">{{ $idx + 1 }}</td>
                                <td>
                                    @if(auth()->user()->hasPermission('module.students'))
                                        <a class="text-link" style="font-weight:600;color:#1e293b" href="{{ route('suite.students.profile', $st->id) }}">{{ $st->name }}</a>
                                    @else
                                        <strong style="color:#1e293b">{{ $st->name }}</strong>
                                    @endif
                                </td>
                                <td style="color:#475569">{{ $st->admission }}</td>
                                <td style="color:#475569">{{ $st->guardian ?: '—' }}</td>
                                <td style="text-align:right;font-weight:600;color:{{ $existingDue > 0 ? '#dc2626' : '#94a3b8' }}">₹{{ number_format($existingDue, 2) }}</td>
                                <td style="width:190px;text-align:right">
                                    <input type="number" step="0.01" min="0" name="amounts[{{ $st->id }}]" value="0.00" style="width:160px;min-height:34px;border:1px solid #cbd8e1;border-radius:6px;padding:4px 10px;text-align:right;font-size:12.5px">
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty">No active students found in this class.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @if($assignStudents->isNotEmpty() && auth()->user()->hasPermission('records.write'))
            <div style="margin-top:14px;display:flex;justify-content:flex-end">
                <button type="submit" class="button" style="background:#4f46e5;color:#fff;min-height:40px;padding:0 20px;font-weight:700;box-shadow:0 4px 12px rgba(79,70,229,.25)">
                    <x-erp-icon name="check"/> Save
                </button>
            </div>
        @endif
    </form>
@endif
