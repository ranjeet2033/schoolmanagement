@if($tab === 'transactions')
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:12px;margin-bottom:16px">
        <div class="card card-body" style="border-left:4px solid #4f46e5;padding:12px 16px">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--muted)">Transactions</div>
            <div style="font-size:22px;font-weight:800;color:#4f46e5;margin-top:2px">{{ number_format($txStats['count'] ?? $allFees->total()) }}</div>
        </div>
        <div class="card card-body" style="border-left:4px solid #16a34a;padding:12px 16px">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--muted)">Collected</div>
            <div style="font-size:22px;font-weight:800;color:#16a34a;margin-top:2px">₹{{ number_format((float) ($txStats['collected'] ?? 0), 2) }}</div>
        </div>
        <div class="card card-body" style="border-left:4px solid #d97706;padding:12px 16px">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--muted)">Pending</div>
            <div style="font-size:22px;font-weight:800;color:#d97706;margin-top:2px">₹{{ number_format((float) ($txStats['pending'] ?? 0), 2) }}</div>
        </div>
        <div class="card card-body" style="border-left:4px solid #0891b2;padding:12px 16px">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--muted)">Discounts</div>
            <div style="font-size:22px;font-weight:800;color:#0891b2;margin-top:2px">₹{{ number_format((float) ($txStats['discounts'] ?? 0), 2) }}</div>
        </div>
    </div>

    <section class="card card-body" style="margin-bottom:16px">
        <form method="get" action="{{ route('suite.fees.workspace') }}" class="form-grid" style="grid-template-columns:150px 150px 140px 170px minmax(160px,1fr) auto auto;align-items:end;gap:10px">
            <input type="hidden" name="tab" value="transactions">
            <label>FROM<input type="date" name="from" value="{{ request('from') }}"></label>
            <label>TO<input type="date" name="to" value="{{ request('to') }}"></label>
            <label>STATUS
                <select name="status_filter">
                    <option value="all">All Statuses</option>
                    <option value="Paid" @selected(request('status_filter') === 'Paid')>Paid</option>
                    <option value="Pending" @selected(request('status_filter') === 'Pending')>Pending</option>
                </select>
            </label>
            <label>CLASS
                <select name="class_id">
                    <option value="">All Classes</option>
                    @foreach($classes as $cl)<option value="{{ $cl->id }}" @selected((int) request('class_id') === (int) $cl->id)>{{ $cl->name }}</option>@endforeach
                </select>
            </label>
            <label>SEARCH<input type="text" name="q" value="{{ request('q') }}" placeholder="Student, admission or fee..."></label>
            <button type="submit" class="button" style="background:#4f46e5;color:#fff;min-height:40px">Filter</button>
            @if(request()->filled('from') || request()->filled('to') || (request()->filled('status_filter') && request('status_filter') !== 'all') || request()->filled('class_id') || request()->filled('q'))
                <a href="{{ route('suite.fees.workspace', ['tab' => 'transactions']) }}" class="button secondary" style="min-height:40px">Clear</a>
            @endif
        </form>
    </section>

    <section class="card">
        <header class="card-header" style="min-height:50px;background:#f8fafc">
            <div style="display:flex;align-items:center;gap:8px">
                <x-erp-icon name="activity" style="color:#4f46e5;width:16px;height:16px"/>
                <h2 style="font-size:14.5px">All Fee Transactions</h2>
            </div>
            <span class="badge" style="background:#eef2ff;color:#4f46e5">{{ number_format($allFees->total()) }} records</span>
        </header>
        <x-erp-datatable-toolbar table-id="tx-table" placeholder="Filter visible rows..." :initial-search="''" />
        <div class="table-wrap">
            <table id="tx-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Order ID / Receipt #</th>
                        <th>Student</th>
                        <th>Payment Mode</th>
                        <th>Amount</th>
                        <th>Gateway Charge</th>
                        <th>Total Paid</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($allFees as $idx => $f)
                        @php
                            $isPaid = $f->status === 'Paid';
                            $netPayable = \App\Support\FeeDiscountHelper::netPayable($f);
                            $netPaid = $isPaid ? (float) ($f->paid_amount ?? $netPayable) : 0.0;
                            $txYear = !empty($f->paid_at)
                                ? \Illuminate\Support\Carbon::parse($f->paid_at)->format('Y')
                                : \Illuminate\Support\Carbon::parse($f->day)->format('Y');
                            $refCode = $isPaid
                                ? 'RCPT-' . $txYear . '-' . str_pad((string) $f->id, 4, '0', STR_PAD_LEFT)
                                : 'FEE_' . $f->school_id . '_' . str_pad((string) $f->id, 6, '0', STR_PAD_LEFT);
                        @endphp
                        <tr class="tx-row" data-tx-search="{{ strtolower($refCode.' '.$f->student_name.' '.($f->admission ?? '').' '.$f->name) }}">
                            <td>{{ $allFees->firstItem() + $idx }}</td>
                            <td>
                                <strong>{{ $refCode }}</strong>
                                <small style="display:block;color:var(--muted);font-size:10.5px">{{ $f->name }}</small>
                            </td>
                            <td>
                                @if(auth()->user()->hasPermission('module.students'))
                                    <a class="text-link" href="{{ route('suite.students.profile', $f->student_id) }}">{{ $f->student_name }}</a>
                                @else
                                    <strong>{{ $f->student_name }}</strong>
                                @endif
                                <small style="display:block;color:var(--muted);font-size:10.5px">{{ $f->admission ?? '—' }}{{ !empty($f->class_name) ? ' · ' . $f->class_name : '' }}</small>
                            </td>
                            <td>{{ $isPaid ? 'Cash / Ledger' : 'Awaiting Payment' }}</td>
                            <td>₹{{ number_format((float) $f->amount, 2) }}</td>
                            <td>₹0.00</td>
                            <td>
                                <strong>₹{{ number_format($netPaid, 2) }}</strong>
                                @if(($f->discount_amount ?? 0) > 0)
                                    <small style="display:block;color:#16a34a;font-size:10px">Disc: -₹{{ number_format((float) $f->discount_amount, 2) }}</small>
                                @elseif(!$isPaid && $netPayable < (float) $f->amount)
                                    <small style="display:block;color:var(--muted);font-size:10px">Net due: ₹{{ number_format($netPayable, 2) }}</small>
                                @endif
                            </td>
                            <td><span class="badge {{ $isPaid ? 'green' : 'amber' }}">{{ $isPaid ? 'Success' : 'Pending' }}</span></td>
                            <td style="white-space:nowrap">
                                @if($isPaid)
                                    {{ !empty($f->paid_at) ? \Illuminate\Support\Carbon::parse($f->paid_at)->format('d M, Y') : 'Unknown' }}
                                @else
                                    <span style="color:var(--muted)">Pending</span>
                                @endif
                                <small style="display:block;color:var(--muted);font-size:10.5px">Due: {{ \Illuminate\Support\Carbon::parse($f->day)->format('d M, Y') }}</small>
                            </td>
                            <td style="white-space:nowrap">
                                <div class="row-actions" style="gap:5px">
                                    @if($isPaid)
                                        <a class="button" style="background:#0891b2;color:#fff;min-height:28px;padding:3px 9px;font-size:11px" href="{{ route('suite.fees.workspace', ['tab' => 'collect', 'student_id' => $f->student_id]) }}">Receipt</a>
                                        @if(auth()->user()->hasPermission('records.write'))
                                            <form method="post" action="{{ route('suite.fees.revert', $f->id) }}" style="display:inline" onsubmit="return confirm('Reverse payment for {{ addslashes($f->name) }}?')">
                                                @csrf
                                                <button type="submit" class="button secondary" style="min-height:28px;padding:3px 9px;font-size:11px;color:#dc2626;border-color:#fecaca">Reverse</button>
                                            </form>
                                        @endif
                                    @elseif(auth()->user()->hasPermission('records.write'))
                                        <a class="button" style="background:#4f46e5;color:#fff;min-height:28px;padding:3px 9px;font-size:11px" href="{{ route('suite.fees.workspace', ['tab' => 'collect', 'student_id' => $f->student_id]) }}">Collect</a>
                                    @endif
                                    @if(!empty($f->phone))
                                        <a class="button secondary" style="min-height:28px;padding:3px 9px;font-size:11px;color:#16a34a;border-color:#bbf7d0" href="https://wa.me/{{ preg_replace('/\D+/', '', $f->phone) }}?text={{ urlencode('Fee Receipt '.$refCode.' for '.$f->student_name.': ₹'.number_format($isPaid ? $netPaid : $netPayable, 2).' ('.$f->status.').') }}" target="_blank" rel="noopener">Send</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="empty">No fee transactions found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $allFees->links() }}</div>
    </section>
    <script>
    document.getElementById('tx-table-search')?.addEventListener('input', (e) => {
        const q = e.target.value.trim().toLowerCase();
        document.querySelectorAll('.tx-row').forEach(r => {
            r.hidden = q !== '' && !r.dataset.txSearch.includes(q);
        });
    });
    document.getElementById('tx-copy-btn')?.addEventListener('click', function () {
        const rows = [...document.querySelectorAll('#tx-table tr:not([hidden])')].map(r => [...r.children].map(c => c.innerText.trim()).join('\t')).join('\n');
        navigator.clipboard?.writeText(rows);
        this.textContent = 'Copied!';
        setTimeout(() => this.textContent = 'Copy', 1500);
    });
    </script>

@elseif($tab === 'online')
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:12px;margin-bottom:16px">
        <div class="card card-body" style="border-left:4px solid #4f46e5;padding:12px 16px">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--muted)">Payment Attempts</div>
            <div style="font-size:22px;font-weight:800;color:#4f46e5;margin-top:2px">{{ number_format($txStats['count'] ?? $allFees->total()) }}</div>
        </div>
        <div class="card card-body" style="border-left:4px solid #16a34a;padding:12px 16px">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--muted)">Verified Paid</div>
            <div style="font-size:22px;font-weight:800;color:#16a34a;margin-top:2px">{{ number_format($txStats['paid_count'] ?? 0) }} <small style="font-size:12px;font-weight:600;color:var(--muted)">(₹{{ number_format((float) ($txStats['collected'] ?? 0), 0) }})</small></div>
        </div>
        <div class="card card-body" style="border-left:4px solid #d97706;padding:12px 16px">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--muted)">Awaiting Verification</div>
            <div style="font-size:22px;font-weight:800;color:#d97706;margin-top:2px">{{ number_format($txStats['pending_count'] ?? 0) }} <small style="font-size:12px;font-weight:600;color:var(--muted)">(₹{{ number_format((float) ($txStats['pending'] ?? 0), 0) }})</small></div>
        </div>
        <div class="card card-body" style="border-left:4px solid #0891b2;padding:12px 16px">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--muted)">Discounts Applied</div>
            <div style="font-size:22px;font-weight:800;color:#0891b2;margin-top:2px">₹{{ number_format((float) ($txStats['discounts'] ?? 0), 2) }}</div>
        </div>
    </div>

    <section class="card card-body" style="margin-bottom:16px">
        <form method="get" action="{{ route('suite.fees.workspace') }}" class="form-grid" style="grid-template-columns:150px 150px 140px 170px minmax(160px,1fr) auto auto;align-items:end;gap:10px">
            <input type="hidden" name="tab" value="online">
            <label>FROM DUE<input type="date" name="from" value="{{ request('from') }}"></label>
            <label>TO DUE<input type="date" name="to" value="{{ request('to') }}"></label>
            <label>STATUS
                <select name="status_filter">
                    <option value="all">All Statuses</option>
                    <option value="Paid" @selected(request('status_filter') === 'Paid')>Paid</option>
                    <option value="Pending" @selected(request('status_filter') === 'Pending')>Pending</option>
                </select>
            </label>
            <label>CLASS
                <select name="class_id">
                    <option value="">All Classes</option>
                    @foreach($classes as $cl)<option value="{{ $cl->id }}" @selected((int) request('class_id') === (int) $cl->id)>{{ $cl->name }}</option>@endforeach
                </select>
            </label>
            <label>SEARCH<input type="text" name="q" value="{{ request('q') }}" placeholder="Student, admission or fee..."></label>
            <button type="submit" class="button" style="background:#4f46e5;color:#fff;min-height:40px">Filter</button>
            @if(request()->filled('from') || request()->filled('to') || (request()->filled('status_filter') && request('status_filter') !== 'all') || request()->filled('class_id') || request()->filled('q'))
                <a href="{{ route('suite.fees.workspace', ['tab' => 'online']) }}" class="button secondary" style="min-height:40px">Clear</a>
            @endif
        </form>
    </section>

    <section class="card">
        <header class="card-header" style="min-height:50px;background:#f8fafc">
            <div style="display:flex;align-items:center;gap:8px">
                <x-erp-icon name="globe" style="color:#4f46e5;width:16px;height:16px"/>
                <h2 style="font-size:14.5px">Payment Attempts &amp; Verifications</h2>
            </div>
            <span class="badge" style="background:#eef2ff;color:#4f46e5">{{ number_format($allFees->total()) }} records</span>
        </header>
        <x-erp-datatable-toolbar table-id="onl-table" placeholder="Filter visible rows..." :initial-search="''" />
        <div class="table-wrap">
            <table id="onl-table">
                <thead>
                    <tr><th>#</th><th>Order Details</th><th>Student</th><th>Amount</th><th>Status</th><th>Proof</th><th>Date</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    @forelse($allFees as $idx => $f)
                        @php
                            $isPaid = $f->status === 'Paid';
                            $netPayable = \App\Support\FeeDiscountHelper::netPayable($f);
                            $effectiveAmt = $isPaid ? (float) ($f->paid_amount ?? $netPayable) : $netPayable;
                            $ordId = 'FEE_' . $f->school_id . '_' . str_pad((string) $f->id, 6, '0', STR_PAD_LEFT);
                        @endphp
                        <tr class="onl-row" data-onl-search="{{ strtolower($ordId.' '.$f->student_name.' '.($f->admission ?? '').' '.$f->name) }}">
                            <td>{{ $allFees->firstItem() + $idx }}</td>
                            <td>
                                <strong style="color:#4f46e5">{{ $ordId }}</strong>
                                <small style="display:block;color:var(--muted)">{{ $f->name }}</small>
                            </td>
                            <td>
                                @if(auth()->user()->hasPermission('module.students'))
                                    <a class="text-link" href="{{ route('suite.students.profile', $f->student_id) }}">{{ $f->student_name }}</a>
                                @else
                                    <strong>{{ $f->student_name }}</strong>
                                @endif
                                <small style="display:block;color:var(--muted);font-size:10.5px">{{ $f->admission ?? '—' }}{{ !empty($f->class_name) ? ' · ' . $f->class_name : '' }}</small>
                            </td>
                            <td>
                                <strong>₹{{ number_format($effectiveAmt, 2) }}</strong>
                                @if(($f->discount_amount ?? 0) > 0)
                                    <small style="display:block;color:#16a34a;font-size:10px">Disc: -₹{{ number_format((float) $f->discount_amount, 2) }}</small>
                                @else
                                    <small style="display:block;color:var(--muted);font-size:10.5px">Billed: ₹{{ number_format((float) $f->amount, 2) }}</small>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $isPaid ? 'green' : 'gray' }}">{{ $isPaid ? '✓ Successful' : 'Pending' }}</span>
                            </td>
                            <td>
                                @if($isPaid)
                                    <a class="button secondary" style="min-height:26px;padding:2px 8px;font-size:11px" href="{{ route('suite.fees.workspace', ['tab' => 'collect', 'student_id' => $f->student_id]) }}">View</a>
                                @else
                                    <span style="color:var(--muted)">—</span>
                                @endif
                            </td>
                            <td style="white-space:nowrap">
                                @if($isPaid)
                                    {{ !empty($f->paid_at) ? \Illuminate\Support\Carbon::parse($f->paid_at)->format('d M, Y') : 'Unknown' }}
                                @else
                                    <span style="color:var(--muted)">Pending</span>
                                @endif
                                <small style="display:block;color:var(--muted);font-size:10.5px">Due: {{ \Illuminate\Support\Carbon::parse($f->day)->format('d M, Y') }}</small>
                            </td>
                            <td style="white-space:nowrap">
                                @if(!$isPaid && auth()->user()->hasPermission('records.write'))
                                    <div class="row-actions" style="gap:5px">
                                        <form method="post" action="{{ route('suite.fees.collect') }}" style="display:inline">@csrf
                                            <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                                            <input type="hidden" name="student_id" value="{{ $f->student_id }}">
                                            <input type="hidden" name="fee_ids[]" value="{{ $f->id }}">
                                            <button type="submit" title="Approve &amp; Mark Paid" class="button secondary" style="min-height:28px;padding:3px 9px;color:#16a34a;border-color:#bbf7d0">✓</button>
                                        </form>
                                        <a href="{{ route('suite.fees.workspace', ['tab' => 'collect', 'student_id' => $f->student_id]) }}" title="Review Ledger" class="button secondary" style="min-height:28px;padding:3px 9px;color:#4f46e5;border-color:#c7d2fe">Ledger</a>
                                    </div>
                                @elseif($isPaid && auth()->user()->hasPermission('records.write'))
                                    <form method="post" action="{{ route('suite.fees.revert', $f->id) }}" style="display:inline" onsubmit="return confirm('Reverse verified payment for {{ addslashes($f->name) }}?')">@csrf
                                        <button type="submit" class="button secondary" style="min-height:28px;padding:3px 9px;font-size:11px;color:#dc2626;border-color:#fecaca">Reverse</button>
                                    </form>
                                @else
                                    <span style="color:#16a34a;font-weight:700;font-size:12px">✓ Paid</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty">No online payment attempts recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $allFees->links() }}</div>
    </section>
    <script>
    document.getElementById('onl-table-search')?.addEventListener('input', (e) => {
        const q = e.target.value.trim().toLowerCase();
        document.querySelectorAll('.onl-row').forEach(r => {
            r.hidden = q !== '' && !r.dataset.onlSearch.includes(q);
        });
    });
    document.getElementById('onl-copy-btn')?.addEventListener('click', function () {
        const rows = [...document.querySelectorAll('#onl-table tr:not([hidden])')].map(r => [...r.children].map(c => c.innerText.trim()).join('\t')).join('\n');
        navigator.clipboard?.writeText(rows);
        this.textContent = 'Copied!';
        setTimeout(() => this.textContent = 'Copy', 1500);
    });
    </script>

@elseif($tab === 'challans')
    @php
        $paidCnt = $challanStats['paid'] ?? $allFees->where('status', 'Paid')->count();
        $pendCnt = $challanStats['pending'] ?? $allFees->where('status', 'Pending')->count();
        $overdueCnt = $challanStats['overdue'] ?? $allFees->where('status', 'Pending')->where('day', '<', now('Asia/Kolkata')->toDateString())->count();
        $totalChallanCnt = $challanStats['total'] ?? $allFees->total();
    @endphp
    <div class="page-heading" style="margin-bottom:12px">
        <div style="display:flex;align-items:center;gap:8px"><x-erp-icon name="file" style="width:20px;height:20px;color:#4f46e5"/><h2 style="margin:0">Fee Challans</h2></div>
        <div class="heading-actions">
            <button type="button" class="button secondary" data-modal-open="challan-how-modal">? How it Works</button>
            @if(auth()->user()->hasPermission('records.write'))
                <button type="button" class="button" style="background:#4f46e5;color:#fff" data-modal-open="generate-challan-modal">+ Generate Challan</button>
            @endif
        </div>
    </div>

    <section class="card card-body" style="margin-bottom:14px">
        <form method="get" action="{{ route('suite.fees.workspace') }}" class="form-grid" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr));align-items:end;gap:12px">
            <input type="hidden" name="tab" value="challans">
            <label>STATUS
                <select name="status_filter">
                    <option value="all">All</option>
                    <option value="Pending" @selected(request('status_filter') === 'Pending')>Awaiting Payment</option>
                    <option value="Paid" @selected(request('status_filter') === 'Paid')>Paid</option>
                </select>
            </label>
            <label>CLASS
                <select name="class_id">
                    <option value="">All Classes</option>
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}" @selected(request('class_id') == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>SEARCH STUDENT<input type="search" name="q" value="{{ request('q') }}" placeholder="Name or Admission No..."></label>
            <div class="row-actions" style="gap:8px">
                <button type="submit" class="button" style="background:#4f46e5;color:#fff;min-height:40px"><x-erp-icon name="search"/> Search</button>
                @if(request()->filled('status_filter') || request()->filled('class_id') || request()->filled('q'))
                    <a href="{{ route('suite.fees.workspace', ['tab' => 'challans']) }}" class="button secondary" style="min-height:40px">Clear</a>
                @endif
            </div>
        </form>
    </section>

    <div class="due-kpi-5" style="grid-template-columns:repeat(4,minmax(0,1fr));margin-bottom:16px">
        <a href="{{ route('suite.fees.workspace', ['tab' => 'challans', 'status_filter' => 'Pending']) }}" class="due-kpi" style="background:linear-gradient(135deg,#eab308,#ca8a04);flex-direction:column;align-items:stretch;gap:8px">
            <div style="display:flex;justify-content:space-between;align-items:center">
                <div><strong style="font-size:22px">{{ $pendCnt }}</strong><span>AWAITING PAYMENT</span></div>
                <x-erp-icon name="alert"/>
            </div>
            <small style="border-top:1px solid rgba(255,255,255,.22);padding-top:6px;font-size:11px;font-weight:700">View Pending →</small>
        </a>
        <a href="{{ route('suite.fees.workspace', ['tab' => 'challans', 'status_filter' => 'Paid']) }}" class="due-kpi" style="background:linear-gradient(135deg,#22c55e,#16a34a);flex-direction:column;align-items:stretch;gap:8px">
            <div style="display:flex;justify-content:space-between;align-items:center">
                <div><strong style="font-size:22px">{{ $paidCnt }}</strong><span>PAID (₹{{ number_format($totalCollected, 0) }})</span></div>
                <x-erp-icon name="check"/>
            </div>
            <small style="border-top:1px solid rgba(255,255,255,.22);padding-top:6px;font-size:11px;font-weight:700">View Paid →</small>
        </a>
        <a href="{{ route('suite.fees.workspace', ['tab' => 'due', 'due_filter' => 'overdue']) }}" class="due-kpi" style="background:linear-gradient(135deg,#ef4444,#dc2626);flex-direction:column;align-items:stretch;gap:8px">
            <div style="display:flex;justify-content:space-between;align-items:center">
                <div><strong style="font-size:22px">{{ $overdueCnt }}</strong><span>OVERDUE</span></div>
                <x-erp-icon name="alert"/>
            </div>
            <small style="border-top:1px solid rgba(255,255,255,.22);padding-top:6px;font-size:11px;font-weight:700">Filter Overdue →</small>
        </a>
        <a href="{{ route('suite.fees.workspace', ['tab' => 'challans']) }}" class="due-kpi" style="background:linear-gradient(135deg,#64748b,#475569);flex-direction:column;align-items:stretch;gap:8px">
            <div style="display:flex;justify-content:space-between;align-items:center">
                <div><strong style="font-size:22px">{{ $totalChallanCnt }}</strong><span>TOTAL CHALLANS</span></div>
                <x-erp-icon name="file"/>
            </div>
            <small style="border-top:1px solid rgba(255,255,255,.22);padding-top:6px;font-size:11px;font-weight:700">View All →</small>
        </a>
    </div>

    <section class="card">
        <header class="card-header" style="min-height:50px;background:#f8fafc"><div><h2 style="font-size:14.5px">Fee Challans</h2></div></header>
        <x-erp-datatable-toolbar table-id="chl-table" placeholder="Search challans..." :initial-search="request('q', '')" />
        <div class="table-wrap">
            <table id="chl-table">
                <thead><tr><th>#</th><th>Challan No</th><th>Student</th><th>Admission No</th><th>Class</th><th>Type</th><th>Amount</th><th>Due Date</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse($allFees as $idx => $f)
                        @php
                            $cNo = 'VCH/' . now()->format('Y') . '/' . str_pad((string) $f->id, 5, '0', STR_PAD_LEFT);
                            $effectiveAmt = $f->status === 'Paid' ? ($f->paid_amount ?? $f->net_amount ?? $f->amount) : ($f->net_amount ?? $f->amount);
                        @endphp
                        <tr class="chl-row" data-chl-search="{{ strtolower($cNo.' '.$f->student_name.' '.$f->admission.' '.$f->name) }}">
                            <td>{{ $allFees->firstItem() + $idx }}</td>
                            <td><strong>{{ $cNo }}</strong></td>
                            <td>
                                @if(auth()->user()->hasPermission('module.students'))
                                    <a class="text-link" href="{{ route('suite.students.profile', $f->student_id) }}">{{ $f->student_name }}</a>
                                @else
                                    <strong>{{ $f->student_name }}</strong>
                                @endif
                            </td>
                            <td>{{ $f->admission }}</td>
                            <td>{{ $f->class_name ?? '—' }}</td>
                            <td><span class="badge cyan">{{ $f->name }}</span></td>
                            <td>
                                <strong>₹{{ number_format((float) $effectiveAmt, 2) }}</strong>
                                @if(($f->discount_amount ?? 0) > 0)
                                    <small style="display:block;color:#16a34a;font-size:10px">Disc: -₹{{ number_format((float) $f->discount_amount, 2) }}</small>
                                @endif
                            </td>
                            <td style="white-space:nowrap">{{ \Illuminate\Support\Carbon::parse($f->day)->format('d M, Y') }}</td>
                            <td><span class="badge {{ $f->status === 'Paid' ? 'green' : 'amber' }}">{{ $f->status }}</span></td>
                            <td style="white-space:nowrap">
                                <div class="row-actions" style="gap:4px">
                                    @if(auth()->user()->hasPermission('records.write'))
                                        <a title="View Ledger" class="button" style="background:#0891b2;color:#fff;min-height:28px;padding:3px 8px;font-size:11px" href="{{ route('suite.fees.workspace', ['tab' => 'collect', 'student_id' => $f->student_id]) }}"><x-erp-icon name="eye" style="width:13px;height:13px"/></a>
                                    @endif
                                    <button type="button" title="Print" onclick="window.print()" class="button secondary" style="min-height:28px;padding:3px 8px;font-size:11px"><x-erp-icon name="file" style="width:13px;height:13px"/></button>
                                    @if($f->status === 'Pending' && auth()->user()->hasPermission('records.write'))
                                        <form method="post" action="{{ route('suite.fees.collect') }}" style="display:inline">@csrf
                                            <input type="hidden" name="student_id" value="{{ $f->student_id }}">
                                            <input type="hidden" name="fee_ids[]" value="{{ $f->id }}">
                                            <button type="submit" title="Mark Paid" class="button" style="background:#16a34a;color:#fff;min-height:28px;padding:3px 8px;font-size:11px">✓</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="empty">No challans found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $allFees->links() }}</div>
    </section>

    @if(auth()->user()->hasPermission('records.write'))
    <div id="generate-challan-modal" data-modal hidden style="position:fixed;inset:0;background:rgba(15,23,42,.5);display:grid;place-items:center;z-index:50;padding:16px">
        <section class="card" style="width:min(100%,460px)">
            <header class="card-header"><div><h2>Generate Fee Challan</h2></div><button type="button" class="icon-button" data-modal-close>✕</button></header>
            <form method="post" action="{{ route('suite.fees.assign') }}" class="card-body">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                <div class="form-grid" style="grid-template-columns:1fr">
                    <label>Student *
                        <select name="student_id" required>
                            @foreach($students as $st)
                                <option value="{{ $st->id }}">{{ $st->name }} ({{ $st->admission }})</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Challan / Fee Title *<input type="text" name="name" required placeholder="e.g. Fee Payment - Term 2"></label>
                    <label>Amount (₹) *<input type="number" step="0.01" min="1" name="amount" required></label>
                    <label>Due Date *<input type="date" name="day" required value="{{ now()->addDays(10)->toDateString() }}"></label>
                </div>
                <div class="heading-actions" style="justify-content:flex-end;margin-top:10px">
                    <button type="button" class="button secondary" data-modal-close>Cancel</button>
                    <button type="submit" class="button" style="background:#4f46e5;color:#fff">Generate Challan</button>
                </div>
            </form>
        </section>
    </div>
    @endif

    <div id="challan-how-modal" data-modal hidden style="position:fixed;inset:0;background:rgba(15,23,42,.5);display:grid;place-items:center;z-index:50;padding:16px">
        <section class="card" style="width:min(100%,440px)">
            <header class="card-header"><div><h2>How Fee Challans Work</h2></div><button type="button" class="icon-button" data-modal-close>✕</button></header>
            <div class="card-body" style="font-size:13px;line-height:1.6;color:#475569">
                <p>1. Click <strong>+ Generate Challan</strong> to issue a payment voucher for any student.</p>
                <p>2. Parents can pay at the bank/counter or online; click <strong>✓</strong> to mark the challan Paid.</p>
                <p style="margin:0">3. Use the 4 status cards above to filter Awaiting Payment, Paid, or Overdue challans.</p>
            </div>
        </section>
    </div>

    <script>
    document.getElementById('chl-table-search')?.addEventListener('input', (e) => {
        const q = e.target.value.trim().toLowerCase();
        document.querySelectorAll('.chl-row').forEach(r => {
            r.hidden = q !== '' && !r.dataset.chlSearch.includes(q);
        });
    });
    document.getElementById('chl-copy-btn')?.addEventListener('click', function () {
        const rows = [...document.querySelectorAll('#chl-table tr:not([hidden])')].map(r => [...r.children].map(c => c.innerText.trim()).join('\t')).join('\n');
        navigator.clipboard?.writeText(rows);
        this.textContent = 'Copied!';
        setTimeout(() => this.textContent = 'Copy', 1500);
    });
    </script>
@endif
