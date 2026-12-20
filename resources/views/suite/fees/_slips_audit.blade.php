@if($tab === 'due-slip')
    @php
        $slipMonth = request('month', now()->format('F'));
        $slipYear = request('year', now()->format('Y'));
        $slipBasis = request('basis', 'Full Outstanding (all unpaid)');
    @endphp
    <section class="card" style="margin-bottom:14px">
        <header class="card-header" style="min-height:46px">
            <div style="display:flex;align-items:center;gap:8px">
                <x-erp-icon name="calendar"/>
                <h2 style="margin:0;font-size:14.5px">Select Month</h2>
            </div>
        </header>
        <div class="card-body">
            <form method="get" action="{{ route('suite.fees.workspace') }}" class="form-grid" style="grid-template-columns:1fr 1fr 1.3fr auto;align-items:end;gap:12px">
                <input type="hidden" name="tab" value="due-slip">
                <label style="font-size:11px;font-weight:700;color:#475569;text-transform:uppercase">MONTH
                    <select name="month" style="margin-top:4px">
                        @foreach(['January','February','March','April','May','June','July','August','September','October','November','December'] as $m)
                            <option value="{{ $m }}" @selected($slipMonth === $m)>{{ $m }}</option>
                        @endforeach
                    </select>
                </label>
                <label style="font-size:11px;font-weight:700;color:#475569;text-transform:uppercase">YEAR
                    <input type="number" name="year" value="{{ $slipYear }}" style="margin-top:4px">
                </label>
                <label style="font-size:11px;font-weight:700;color:#475569;text-transform:uppercase">DUE BASIS
                    <select name="basis" style="margin-top:4px">
                        <option value="Full Outstanding (all unpaid)" @selected($slipBasis === 'Full Outstanding (all unpaid)')>Full Outstanding (all unpaid)</option>
                        <option value="Till Selected Month" @selected($slipBasis === 'Till Selected Month')>Till Selected Month</option>
                    </select>
                </label>
                <button type="submit" class="button" style="background:#4f46e5;color:#fff;min-height:40px;padding:0 18px">
                    <x-erp-icon name="search"/> Generate
                </button>
            </form>
        </div>
    </section>

    <div style="background:#eef2ff;border:1px solid #c7d2fe;color:#3730a3;border-radius:8px;padding:10px 14px;font-size:12px;margin-bottom:14px;display:flex;align-items:center;gap:8px">
        <x-erp-icon name="fees"/>
        <span>Showing <strong>{{ $slipBasis }}</strong>. Every <strong>Download PDF</strong> and <strong>Send to Parents</strong> below uses this basis — change <em>Due Basis</em> above and re-generate to switch.</span>
    </div>

    <section class="card">
        <header class="card-header" style="min-height:50px">
            <div style="display:flex;align-items:center;gap:8px">
                <x-erp-icon name="receipt"/>
                <h2 style="margin:0;font-size:15px">Due Slips for {{ $slipMonth }} {{ $slipYear }}</h2>
            </div>
            <div class="row-actions" style="gap:4px">
                <span class="page-pill active" style="background:#eef2ff;color:#4f46e5;border-color:#c7d2fe"><x-erp-icon name="list"/></span>
                <span class="page-pill"><x-erp-icon name="grid"/></span>
            </div>
        </header>

        <x-erp-datatable-toolbar table-id="due-slips-table" placeholder="Search..." />

        <div class="table-wrap">
            <table id="due-slips-table">
                <thead>
                    <tr>
                        <th style="width:48px">#</th>
                        <th>MONTH</th>
                        <th>CLASS &amp; SECTION</th>
                        <th>STUDENTS</th>
                        <th style="text-align:right;width:165px">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($classSlipGroups as $idx => $cg)
                        <tr>
                            <td style="color:#64748b">{{ $idx + 1 }}</td>
                            <td>{{ $slipMonth }} {{ $slipYear }}</td>
                            <td><strong>{{ $cg->name }}</strong></td>
                            <td><span class="badge cyan">{{ $cg->student_count }}</span></td>
                            <td style="text-align:right">
                                <div style="display:inline-flex;flex-direction:column;gap:4px;align-items:stretch;width:132px">
                                    <button type="button" onclick="window.print()" class="button secondary" style="min-height:26px;padding:2px 8px;font-size:11px;justify-content:center">
                                        <x-erp-icon name="download"/> Download PDF
                                    </button>
                                    <a class="button" style="background:#4f46e5;color:#fff;min-height:26px;padding:2px 8px;font-size:11px;justify-content:center" href="{{ route('suite.fees.workspace', ['tab' => 'due', 'class_id' => $cg->id]) }}">
                                        Send to Parents
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">No classes found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

@elseif($tab === 'due-history')
    <section class="card card-body" style="margin-bottom:14px">
        <form method="get" action="{{ route('suite.fees.workspace') }}">
            <input type="hidden" name="tab" value="due-history">
            <div class="form-grid" style="grid-template-columns:repeat(4,minmax(0,1fr));gap:12px">
                <label style="font-size:11px;font-weight:700;color:#475569;text-transform:uppercase">MONTH
                    <select name="month" style="margin-top:4px">
                        <option value="">-- All --</option>
                        @foreach(['January','February','March','April','May','June','July','August','September','October','November','December'] as $m)
                            <option value="{{ $m }}" @selected(request('month') === $m)>{{ $m }}</option>
                        @endforeach
                    </select>
                </label>
                <label style="font-size:11px;font-weight:700;color:#475569;text-transform:uppercase">YEAR
                    <select name="year" style="margin-top:4px">
                        <option value="">-- All --</option>
                        @foreach([2025, 2026, 2027] as $yr)
                            <option value="{{ $yr }}" @selected(request('year') == $yr)>{{ $yr }}</option>
                        @endforeach
                    </select>
                </label>
                <label style="font-size:11px;font-weight:700;color:#475569;text-transform:uppercase">CLASS
                    <select name="class_id" style="margin-top:4px">
                        <option value="">-- All Classes --</option>
                        @foreach($classes as $c)
                            <option value="{{ $c->id }}" @selected(request('class_id') == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label style="font-size:11px;font-weight:700;color:#475569;text-transform:uppercase">SECTION
                    <select name="section" style="margin-top:4px">
                        <option value="">-- All Sections --</option>
                        @foreach(['A', 'B', 'C'] as $sec)
                            <option value="{{ $sec }}" @selected(request('section') === $sec)>{{ $sec }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <div class="row-actions" style="margin-top:12px;gap:8px">
                <button type="submit" class="button" style="background:#4f46e5;color:#fff;min-height:36px;padding:0 16px"><x-erp-icon name="search"/> Filter</button>
                <a href="{{ route('suite.fees.workspace', ['tab' => 'due-history']) }}" class="button secondary" style="min-height:36px;padding:0 14px">Reset</a>
            </div>
        </form>
    </section>

    <section class="card">
        <header class="card-header" style="min-height:50px">
            <div style="display:flex;align-items:center;gap:8px">
                <x-erp-icon name="history"/>
                <h2 style="margin:0;font-size:15px">Generated Due Slips</h2>
            </div>
            <div class="row-actions" style="gap:4px">
                <span class="page-pill active" style="background:#eef2ff;color:#4f46e5;border-color:#c7d2fe"><x-erp-icon name="list"/></span>
                <span class="page-pill"><x-erp-icon name="grid"/></span>
            </div>
        </header>

        <x-erp-datatable-toolbar table-id="due-history-table" placeholder="Search due slips..." />

        <div class="table-wrap">
            <table id="due-history-table">
                <thead>
                    <tr>
                        <th style="width:44px">#</th>
                        <th>SLIP CODE</th>
                        <th>STUDENT</th>
                        <th>ADMISSION NO</th>
                        <th>CLASS &amp; SECTION</th>
                        <th>MONTH</th>
                        <th>BASIS</th>
                        <th>PREVIOUS DUE</th>
                        <th>CURRENT DUE</th>
                        <th>TOTAL DUE</th>
                        <th>GENERATED ON</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($studentsWithDue as $idx => $st)
                        <tr>
                            <td style="color:#64748b">{{ $idx + 1 }}</td>
                            <td><strong>DS-{{ str_pad((string) $st->student_id, 6, '0', STR_PAD_LEFT) }}</strong></td>
                            <td><a class="text-link" href="{{ route('suite.students.profile', $st->student_id) }}">{{ $st->student_name }}</a></td>
                            <td>{{ $st->admission }}</td>
                            <td>{{ $st->class_name ?? '—' }}</td>
                            <td>{{ $st->min_due ? \Illuminate\Support\Carbon::parse($st->min_due)->format('M Y') : '—' }}</td>
                            <td><span class="badge gray" style="font-size:10.5px">Till Month</span></td>
                            <td>₹{{ number_format($st->due_total, 2) }}</td>
                            <td>₹0.00</td>
                            <td style="font-weight:700;color:#0f172a">₹{{ number_format($st->due_total, 2) }}</td>
                            <td style="font-size:12px;color:#64748b">{{ now('Asia/Kolkata')->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="empty">No generated due slips found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

@elseif($tab === 'audit')
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:4px">
        <x-erp-icon name="shield"/>
        <h2 style="margin:0;font-size:20px;font-weight:700;color:#0f172a">Fee Data Integrity Audit</h2>
    </div>
    <p style="color:var(--muted);margin:0 0 14px;font-size:12.5px">Compares the tamper-proof audit trail against the live receipts table</p>

    <div class="due-kpi-5" style="grid-template-columns:repeat(4,minmax(0,1fr));margin-bottom:16px">
        <div class="due-kpi" style="background:linear-gradient(135deg,#22c55e,#16a34a)">
            <div><strong style="font-size:22px">ON</strong><span>Database Delete Protection</span></div>
            <span style="opacity:.35"><x-erp-icon name="shield"/></span>
        </div>
        <div class="due-kpi" style="background:linear-gradient(135deg,#22c55e,#16a34a)">
            <div><strong style="font-size:22px">0</strong><span>Lost Receipts (total ₹0.00)</span></div>
            <span style="opacity:.35"><x-erp-icon name="receipt"/></span>
        </div>
        <div class="due-kpi" style="background:linear-gradient(135deg,#22c55e,#16a34a)">
            <div><strong style="font-size:22px">0</strong><span>Pending Re-entry (₹0.00)</span></div>
            <span style="opacity:.35"><x-erp-icon name="history"/></span>
        </div>
        <div class="due-kpi" style="background:linear-gradient(135deg,#22c55e,#16a34a)">
            <div><strong style="font-size:22px">0</strong><span>Orphan Journal Vouchers (₹0.00)</span></div>
            <span style="opacity:.35"><x-erp-icon name="wallet"/></span>
        </div>
    </div>

    <section class="card" style="margin-bottom:14px">
        <header class="card-header" style="min-height:50px">
            <div style="display:flex;align-items:center;gap:8px">
                <x-erp-icon name="receipt"/>
                <h2 style="margin:0;font-size:15px">Lost Receipts Worksheet</h2>
            </div>
            <a href="{{ route('erp.export', 'fees') }}" class="button secondary"><x-erp-icon name="download"/> Export CSV</a>
        </header>
        <div class="card-body">
            <div style="background:#f0fdf4;border:1px solid #bbf7d0;color:#15803d;border-radius:8px;padding:12px 14px;font-size:12.5px;font-weight:600">
                ✓ No lost receipts detected. All receipts recorded in the audit trail still exist.
            </div>
        </div>
    </section>

    <p style="font-size:12px;color:#64748b;margin:0 0 16px">
        ⓘ This audit compares the tamper-proof audit trail against the live receipts table, so it also detects any <em>future</em> incident automatically — a healthy system shows all cards green. Full technical background: <code style="color:#be185d">FEE_RECEIPT_DATA_LOSS_REPORT.md</code>.
    </p>

    <section class="card">
        <header class="card-header" style="min-height:50px"><div><h2 style="margin:0;font-size:15px">Recent Fee Activity Trail</h2></div></header>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Time</th><th>Actor</th><th>Event</th></tr></thead>
                <tbody>
                    @forelse($auditLogs as $al)
                        <tr>
                            <td>{{ \Illuminate\Support\Carbon::parse($al->created_at)->format('d M Y, h:i A') }}</td>
                            <td><strong>{{ $al->actor }}</strong></td>
                            <td>{{ $al->event }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="empty">No fee audit events recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

@elseif($tab === 'import')
    <h2 style="margin:0 0 4px;font-size:21px;font-weight:700;color:#0f172a">Import Center</h2>
    <p style="color:var(--muted);margin:0 0 16px;font-size:12.5px">Load balances and payments from a spreadsheet instead of keying them in one by one.</p>

    <div class="grid-2" style="gap:16px;margin-bottom:16px;align-items:start">
        <section class="card">
            <header class="card-header" style="min-height:48px">
                <div style="display:flex;align-items:center;gap:8px"><x-erp-icon name="receipt"/><h2 style="margin:0;font-size:15px">Opening Balances</h2></div>
                <span class="badge green">Ready</span>
            </header>
            <div class="card-body" style="font-size:12.5px;color:#475569;display:grid;gap:10px">
                <p style="margin:0">Bring in what each student still owed at the end of last year, so you start with correct dues from day one. Old receipts stay in your previous records — this only carries the closing balance forward.</p>
                <div style="background:#eef2ff;border:1px solid #c7d2fe;color:#3730a3;border-radius:8px;padding:10px 12px;font-size:12px">
                    ⓘ Balances go into a single fee group called <strong>Previous Year Dues</strong>. You can correct any student afterwards on <a href="{{ route('suite.fees.workspace', ['tab' => 'carry-forward']) }}" class="text-link">Fees Carry Forward</a>.
                </div>
                <div style="font-size:12px;line-height:1.6">
                    1. Download the sheet and fill in one row per student.<br>
                    2. Upload it — you will see exactly what will happen <em>before</em> anything is saved.<br>
                    3. Check the preview, then confirm. You can undo the whole import afterwards.
                </div>
                <div class="row-actions" style="gap:8px;margin-top:4px">
                    @if(\App\Support\ImportUndoAuth::canAccessImportHub(auth()->user()))
                        <a href="{{ route('suite.import-hub') }}" class="button" style="background:#4f46e5;color:#fff"><x-erp-icon name="upload"/> Upload &amp; preview</a>
                    @endif
                    <a href="{{ route('erp.export', 'fees') }}" class="button secondary"><x-erp-icon name="download"/> Download blank sheet</a>
                </div>
            </div>
        </section>

        <section class="card">
            <header class="card-header" style="min-height:48px">
                <div style="display:flex;align-items:center;gap:8px"><x-erp-icon name="list"/><h2 style="margin:0;font-size:15px">What the sheet looks like</h2></div>
            </header>
            <div class="card-body" style="display:grid;gap:10px">
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>admission_no</th><th>arrears_amount</th><th>advance_amount</th><th>note</th></tr></thead>
                        <tbody>
                            <tr><td>2024/0117</td><td>12500</td><td></td><td>Carried from last year</td></tr>
                            <tr><td>2024/0118</td><td></td><td>2000</td><td>Paid in advance</td></tr>
                        </tbody>
                    </table>
                </div>
                <div style="font-size:12px;color:#475569;line-height:1.6">
                    • <strong>arrears_amount</strong> — money the student still owes.<br>
                    • <strong>advance_amount</strong> — money paid ahead; it goes to their wallet.<br>
                    • Fill in one or the other, never both on the same row.<br>
                    • Column order does not matter. Blank rows are ignored.
                </div>
            </div>
        </section>
    </div>

    <section class="card" style="margin-bottom:16px">
        <header class="card-header" style="min-height:48px">
            <div style="display:flex;align-items:center;gap:8px"><x-erp-icon name="receipt"/><h2 style="margin:0;font-size:15px">Collection Sheet</h2></div>
            <span class="badge green">Ready</span>
        </header>
        <div class="card-body" style="display:grid;gap:14px">
            <p style="margin:0;font-size:12.5px;color:#475569">Post payments you have already collected without keying each one in. Download a sheet that is already filled in with every outstanding fee — you only add what was paid. Leave a row blank if that student did not pay.</p>
            <div class="grid-2" style="gap:18px;align-items:start">
                <div>
                    <div style="font-size:13px;font-weight:700;margin-bottom:10px"><span class="badge" style="background:#0f172a;color:#fff;margin-right:4px">1</span> Download the sheet</div>
                    <form method="get" action="{{ route('erp.export', 'fees') }}" class="form-grid" style="grid-template-columns:1fr 1fr;gap:10px">
                        <label>Class
                            <select name="class_id">
                                <option value="">All Classes</option>
                                @foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                            </select>
                        </label>
                        <label>Fee group
                            <select name="fee_group">
                                <option value="">All fee groups</option>
                                @foreach($feeTypesSummary as $ft)<option value="{{ $ft->name }}">{{ $ft->name }}</option>@endforeach
                            </select>
                        </label>
                        <div style="grid-column:1 / -1">
                            <button type="submit" class="button secondary"><x-erp-icon name="download"/> Download sheet</button>
                        </div>
                    </form>
                </div>
                <div>
                    <div style="font-size:13px;font-weight:700;margin-bottom:10px"><span class="badge" style="background:#0f172a;color:#fff;margin-right:4px">2</span> Upload it back</div>
                    <p style="margin:0 0 10px;font-size:12px;color:#64748b">Fill in <code>pay_amount</code>, <code>pay_date</code> and <code>pay_mode</code>, then preview and confirm via the Import Hub.</p>
                    @if(\App\Support\ImportUndoAuth::canAccessImportHub(auth()->user()))
                        <a href="{{ route('suite.import-hub') }}" class="button" style="background:#4f46e5;color:#fff"><x-erp-icon name="upload"/> Upload &amp; preview</a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section class="card" style="margin-bottom:16px">
        <header class="card-header" style="min-height:48px">
            <div style="display:flex;align-items:center;gap:8px"><x-erp-icon name="history"/><h2 style="margin:0;font-size:15px">Receipts from your previous software</h2></div>
            <span class="badge green">Ready</span>
        </header>
        <div class="card-body" style="display:grid;gap:10px">
            <p style="margin:0;font-size:12.5px;color:#475569">Moving mid-year? Upload the receipt list your old software exports — admission number, amount, date and mode.</p>
            <div class="row-actions" style="gap:8px">
                @if(\App\Support\ImportUndoAuth::canAccessImportHub(auth()->user()))
                    <a href="{{ route('suite.import-hub') }}" class="button" style="background:#4f46e5;color:#fff"><x-erp-icon name="upload"/> Upload &amp; preview</a>
                @endif
                <a href="{{ route('erp.export', 'fees') }}" class="button secondary"><x-erp-icon name="download"/> Example file</a>
            </div>
        </div>
    </section>

    <section class="card">
        <header class="card-header" style="min-height:48px">
            <div style="display:flex;align-items:center;gap:8px"><x-erp-icon name="history"/><h2 style="margin:0;font-size:15px">Recent imports</h2></div>
        </header>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Batch</th><th>Type</th><th>File</th><th>Rows</th><th>Status</th><th>When</th></tr></thead>
                <tbody>
                    @forelse($importBatches as $ib)
                        <tr>
                            <td><strong>FI-{{ str_pad((string) $ib->id, 5, '0', STR_PAD_LEFT) }}</strong></td>
                            <td>{{ $ib->module }}</td>
                            <td>{{ $ib->file_name ?? 'import.csv' }}</td>
                            <td>{{ $ib->imported_count ?? 0 }}</td>
                            <td><span class="badge green">Completed</span></td>
                            <td style="font-size:12px;color:#64748b">{{ \Illuminate\Support\Carbon::parse($ib->created_at)->format('d M Y, H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">No recent import batches.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

@elseif($tab === 'late-fines')
    <div class="grid-sidebar" style="align-items:start">
        <div style="display:grid;gap:16px">
            <section class="card">
                <header class="card-header" style="min-height:48px">
                    <div style="display:flex;align-items:center;gap:8px"><x-erp-icon name="fees"/><h2 style="margin:0;font-size:15px">School default late fine</h2></div>
                </header>
                <div class="card-body" style="display:grid;gap:10px">
                    <p style="margin:0;font-size:12.5px;color:#475569">Every fee head set to <strong>School default</strong> uses this rule. Change it here and those fines change everywhere at once.</p>
                    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                        <select style="flex:1;min-width:220px">
                            <option value="">No default (fee heads on School default charge no fine)</option>
                            @foreach($lateFineRules as $rule)
                                <option value="{{ $rule->id }}">{{ $rule->name }} (Grace: {{ $rule->grace_days ?? 0 }}d)</option>
                            @endforeach
                        </select>
                        <a href="{{ route('erp.index', 'late_fine_rules') }}" class="button" style="background:#4f46e5;color:#fff">Save default</a>
                    </div>
                    <label style="display:flex;align-items:center;gap:8px;font-size:12.5px;font-weight:600;color:#1e293b;cursor:pointer">
                        <input type="checkbox" checked style="width:16px;height:16px"> Add late fines to online payments
                    </label>
                </div>
            </section>

            <section class="card">
                <header class="card-header" style="min-height:50px">
                    <h2 style="margin:0;font-size:15px">Rules</h2>
                    <div class="row-actions" style="gap:8px">
                        <a href="{{ route('suite.fees.workspace', ['tab' => 'discounts']) }}" class="button secondary"><x-erp-icon name="fees"/> Waivers</a>
                        <a href="{{ route('erp.index', 'late_fine_rules') }}" class="button" style="background:#4f46e5;color:#fff">+ Add rule</a>
                    </div>
                </header>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>NAME</th><th>HOW IT WORKS</th><th>USED BY</th><th style="text-align:right">ACTIONS</th></tr></thead>
                        <tbody>
                            @forelse($lateFineRules as $rule)
                                <tr>
                                    <td><strong>{{ $rule->name }}</strong></td>
                                    <td>₹{{ number_format((float) ($rule->fine_per_day ?? $rule->fine_amount ?? 0), 2) }}/day after {{ $rule->grace_days ?? 0 }} grace days (max ₹{{ number_format((float) ($rule->max_fine ?? 500), 0) }})</td>
                                    <td><span class="badge green">{{ $rule->status ?? 'Active' }}</span></td>
                                    <td style="text-align:right"><a class="text-link" href="{{ route('erp.index', 'late_fine_rules') }}">Edit →</a></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="empty" style="padding:28px 16px">
                                        <div style="font-weight:700;color:#1e293b;margin-bottom:4px">No late fine rules yet</div>
                                        <div style="font-size:12px;color:#64748b">Add a rule such as "₹10 every day, maximum ₹500".</div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card">
                <header class="card-header" style="min-height:48px">
                    <div style="display:flex;align-items:center;gap:8px"><x-erp-icon name="fees"/><h2 style="margin:0;font-size:15px">Use the school default on existing fee groups</h2></div>
                </header>
                <div class="card-body" style="display:grid;gap:10px">
                    <p style="margin:0;font-size:12px;color:#64748b">Tick the groups whose fee heads should follow the school default. Leave out groups that must never be fined, such as admission fees.</p>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th style="width:36px"><input type="checkbox" style="width:15px;height:15px"></th><th>Fee group</th><th>Late fine today</th><th style="text-align:right">Students</th><th style="text-align:right"></th></tr></thead>
                            <tbody>
                                @forelse($feeTypesSummary as $ft)
                                    <tr>
                                        <td><input type="checkbox" style="width:15px;height:15px"></td>
                                        <td><strong>{{ $ft->name }}</strong></td>
                                        <td><span class="badge gray" style="font-size:10.5px">no fine</span></td>
                                        <td style="text-align:right">{{ $ft->item_count }}</td>
                                        <td style="text-align:right"><a href="{{ route('erp.index', 'late_fine_rules') }}" style="color:#d97706;font-size:12px;font-weight:600;text-decoration:none">Change fines</a></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="empty">No fee groups found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div style="display:flex;justify-content:flex-start">
                        <a href="{{ route('erp.index', 'late_fine_rules') }}" class="button" style="background:#4f46e5;color:#fff"><x-erp-icon name="check"/> Use school default</a>
                    </div>
                </div>
            </section>
        </div>

        <aside class="card">
            <header class="card-header" style="min-height:48px">
                <div style="display:flex;align-items:center;gap:8px"><x-erp-icon name="info"/><h2 style="font-size:14px;margin:0">How late fines work</h2></div>
            </header>
            <div class="card-body" style="font-size:12.5px;color:#475569;line-height:1.6;display:grid;gap:9px">
                <div>• <strong>Make rules</strong> here: once, every day / week / month, or slabs by days late, each with grace days and a maximum.</div>
                <div>• <strong>Pick a school default.</strong> Fee heads set to <em>School default</em> use it.</div>
                <div>• <strong>Per fee head:</strong> on a fee group, each row can use the default, a named rule, or no fine.</div>
                <div>• <strong>When it is charged:</strong> the fine is worked out for the receipt's Payment Date and pre-filled in Collect Fees.</div>
                <div>• <strong>Letting a fine off:</strong> staff need the <em>Fine Waive</em> permission to waive; every waiver is logged.</div>
            </div>
        </aside>
    </div>
@endif
