@if($tab === 'groups')
    @php
        $grpTotalBilled = (float) $feeTypesSummary->sum('total_amount');
        $grpTotalPaid = (float) $feeTypesSummary->sum('paid_amount');
        $grpTotalDue = (float) $feeTypesSummary->sum('due_amount');
        $grpTotalDisc = (float) $feeTypesSummary->sum('discount_amount');
    @endphp
    <div class="page-heading" style="margin-bottom:14px;align-items:center">
        <div><h2 style="margin:0;font-size:20px;font-weight:700;color:#0f172a">Fee Groups</h2></div>
        <div class="heading-actions" style="gap:8px">
            <button type="button" class="button secondary" onclick="document.getElementById('how-fee-groups-modal').classList.add('open')">
                <x-erp-icon name="info"/> How it works
            </button>
            <a href="{{ route('suite.fees.workspace', ['tab' => 'assign']) }}" class="button" style="background:#4f46e5;color:#fff">
                + Add New Fee Group
            </a>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:12px;margin-bottom:16px">
        <div class="card card-body" style="border-left:4px solid #4f46e5;padding:12px 16px">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--muted)">Fee Groups</div>
            <div style="font-size:22px;font-weight:800;color:#4f46e5;margin-top:2px">{{ number_format($feeTypesSummary->count()) }}</div>
        </div>
        <div class="card card-body" style="border-left:4px solid #0891b2;padding:12px 16px">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--muted)">Total Billed</div>
            <div style="font-size:22px;font-weight:800;color:#0891b2;margin-top:2px">₹{{ number_format($grpTotalBilled, 2) }}</div>
        </div>
        <div class="card card-body" style="border-left:4px solid #16a34a;padding:12px 16px">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--muted)">Collected</div>
            <div style="font-size:22px;font-weight:800;color:#16a34a;margin-top:2px">₹{{ number_format($grpTotalPaid, 2) }}</div>
        </div>
        <div class="card card-body" style="border-left:4px solid #dc2626;padding:12px 16px">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--muted)">Pending</div>
            <div style="font-size:22px;font-weight:800;color:#dc2626;margin-top:2px">₹{{ number_format($grpTotalDue, 2) }}</div>
        </div>
    </div>

    <section class="card">
        <header class="card-header" style="min-height:50px">
            <div style="display:flex;align-items:center;gap:8px">
                <x-erp-icon name="fees"/>
                <h2 style="margin:0;font-size:15px">Fee Groups</h2>
            </div>
            <span class="badge" style="background:#eef2ff;color:#4f46e5">{{ number_format($feeTypesSummary->count()) }} groups</span>
        </header>

        <x-erp-datatable-toolbar table-id="fee-groups-table" placeholder="Search fee groups..." />

        <div class="table-wrap">
            <table id="fee-groups-table">
                <thead>
                    <tr>
                        <th style="width:48px">#</th>
                        <th>NAME</th>
                        <th>FEE TYPES &amp; DETAILS</th>
                        <th style="text-align:right">TOTAL AMOUNT (₹)</th>
                        <th style="text-align:right;width:150px">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($feeTypesSummary as $idx => $ft)
                        @php
                            $perStudentAmt = $ft->item_count > 0 ? ($ft->total_amount / $ft->item_count) : $ft->total_amount;
                            $discAmt = (float) ($ft->discount_amount ?? 0);
                        @endphp
                        <tr>
                            <td style="color:#64748b">{{ $idx + 1 }}</td>
                            <td><strong style="color:#0f172a">{{ $ft->name }}</strong></td>
                            <td>
                                <div style="font-size:12.5px;color:#1e293b">
                                    <strong>{{ $ft->name }}:</strong> ₹{{ number_format($perStudentAmt, 2) }} <span style="color:#64748b;font-size:11px">(avg)</span>
                                </div>
                                <div style="font-size:11px;color:#64748b;margin-top:2px">
                                    Assigned: {{ $ft->item_count }} item(s) | Collected: <span style="color:#16a34a;font-weight:600">₹{{ number_format((float) $ft->paid_amount, 2) }}</span> | Pending: <span style="color:#dc2626;font-weight:600">₹{{ number_format((float) $ft->due_amount, 2) }}</span>@if($discAmt > 0) | Disc: <span style="color:#0891b2">₹{{ number_format($discAmt, 2) }}</span>@endif
                                </div>
                            </td>
                            <td style="text-align:right;font-weight:700;color:#0f172a">₹{{ number_format((float) $ft->total_amount, 2) }}</td>
                            <td style="text-align:right">
                                <div class="row-actions" style="justify-content:flex-end;gap:4px">
                                    <a href="{{ route('suite.fees.workspace', ['tab' => 'assign']) }}" title="Assign to Students" style="display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:5px;color:#475569;text-decoration:none"><x-erp-icon name="users"/></a>
                                    <a href="{{ route('suite.fees.workspace', ['tab' => 'carry-forward', 'fee_group' => $ft->name]) }}" title="Bulk Entry / Carry Forward" style="display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:5px;color:#475569;text-decoration:none"><x-erp-icon name="receipt"/></a>
                                    <a href="{{ route('suite.fees.workspace', ['tab' => 'due', 'q' => $ft->name]) }}" title="Search Dues" style="display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:5px;color:#d97706;text-decoration:none"><x-erp-icon name="warning"/></a>
                                    <a href="{{ route('suite.fees.workspace', ['tab' => 'transactions', 'q' => $ft->name]) }}" title="View Transactions" style="display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:5px;color:#4f46e5;text-decoration:none"><x-erp-icon name="eye"/></a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">No fee groups created yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div id="how-fee-groups-modal" class="modal-backdrop">
        <div class="modal-panel" style="max-width:520px">
            <header class="modal-header">
                <h3>How Fee Groups Work</h3>
                <button type="button" class="icon-button" onclick="this.closest('.modal-backdrop').classList.remove('open')">✕</button>
            </header>
            <div class="modal-body" style="display:grid;gap:8px;font-size:13px;color:#334155;line-height:1.55">
                <div><strong>1. Group Fee Heads:</strong> Bundle tuition, transport, admission, or exam fees into named groups.</div>
                <div><strong>2. Assign to Classes:</strong> Use <em>Assign Fees</em> or <em>Carry Forward</em> to apply a fee group across a class.</div>
                <div><strong>3. Track Collection:</strong> View real-time assigned, collected, and pending totals per group.</div>
            </div>
        </div>
    </div>

@elseif($tab === 'discounts')
    @if(auth()->user()->hasPermission('records.write'))
        <div style="display:flex;justify-content:flex-end;margin-bottom:12px">
            <button type="button" class="button" style="background:#4f46e5;color:#fff" onclick="document.getElementById('add-discount-modal').classList.add('open')">
                + Add New Discount
            </button>
        </div>
    @endif

    <div class="grid-sidebar" style="align-items:start">
        <section class="card">
            <header class="card-header" style="min-height:50px">
                <div style="display:flex;align-items:center;gap:8px">
                    <span style="font-weight:800;color:#4f46e5">%</span>
                    <h2 style="margin:0;font-size:15px">Fees Discounts</h2>
                </div>
                <span class="badge" style="background:#eef2ff;color:#4f46e5">{{ number_format($feeDiscounts->count()) }} rules</span>
            </header>

            <x-erp-datatable-toolbar table-id="fee-discounts-table" placeholder="Search discounts..." />

            <div class="table-wrap">
                <table id="fee-discounts-table">
                    <thead>
                        <tr>
                            <th style="width:44px">#</th>
                            <th>NAME</th>
                            <th>CODE</th>
                            <th>TYPE</th>
                            <th>AMOUNT / PERCENTAGE</th>
                            <th>APPLIED</th>
                            <th style="text-align:right">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($feeDiscounts as $idx => $d)
                            <tr>
                                <td style="color:#64748b">{{ $idx + 1 }}</td>
                                <td><strong>{{ $d->name }}</strong></td>
                                <td><span class="badge gray">{{ $d->code }}</span></td>
                                <td><span class="badge {{ $d->discount_type === 'Fixed' ? 'green' : 'cyan' }}">{{ $d->discount_type }}</span></td>
                                <td>{{ $d->discount_type === 'Percentage' ? rtrim(rtrim(number_format((float) $d->value, 2), '0'), '.') . '%' : '₹' . number_format((float) $d->value, 2) }}</td>
                                <td style="font-size:12px;color:#475569">
                                    {{ (int) ($d->usage_count ?? 0) }} item(s)
                                    @if(($d->total_saved ?? 0) > 0)
                                        <small style="display:block;color:#16a34a;font-size:10.5px">₹{{ number_format((float) $d->total_saved, 2) }} saved</small>
                                    @endif
                                </td>
                                <td style="text-align:right;white-space:nowrap">
                                    @if(auth()->user()->hasPermission('records.write'))
                                        <div class="row-actions" style="justify-content:flex-end;gap:6px;align-items:center">
                                            <a href="{{ route('suite.fees.workspace', ['tab' => 'collect', 'discount_id' => $d->id]) }}" class="text-link" style="font-size:12px;margin-right:4px">Apply →</a>
                                            <button type="button" title="Edit Discount" class="icon-button" style="width:28px;height:28px" onclick="openEditDiscountModal({{ (int) $d->id }}, @js($d->name), @js($d->code), @js($d->discount_type), {{ (float) $d->value }})">
                                                <x-erp-icon name="edit"/>
                                            </button>
                                            <form method="post" action="{{ route('suite.fees.discounts.delete', $d->id) }}" style="display:inline" onsubmit="return confirm('Remove discount rule {{ addslashes($d->name) }}?')">
                                                @csrf
                                                <button type="submit" title="Delete Discount" class="icon-button" style="width:28px;height:28px;color:#dc2626">
                                                    <x-erp-icon name="trash"/>
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <span style="color:var(--muted);font-size:11.5px">Read-only</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="empty">No fee discount rules configured for this school yet. Click <strong>+ Add New Discount</strong> to create one.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <aside class="card">
            <header class="card-header" style="min-height:48px">
                <div style="display:flex;align-items:center;gap:8px">
                    <x-erp-icon name="info"/>
                    <h2 style="font-size:14px;margin:0">How Fee Discounts work</h2>
                </div>
            </header>
            <div class="card-body" style="font-size:12.5px;color:#475569;line-height:1.6;display:grid;gap:10px">
                <div>• <strong>Create the rule</strong> — define the discount here, e.g. a "Sibling Discount" of 10% or a "Staff Concession" of ₹500 fixed.</div>
                <div>• <strong>Assign it</strong> — click <strong>Apply →</strong> or go to <strong>Collect Fees</strong> to apply this discount to a student's pending fees.</div>
                <div>• <strong>Auto calculation</strong> — when you collect fees, the system deducts it from the total bill automatically.</div>
                <div style="background:#fefce8;border:1px solid #fde68a;color:#854d0e;padding:10px 12px;border-radius:8px;font-size:12px">
                    <strong>⚠ Percentage (%)</strong> discounts scale with the total fee, while <strong>Fixed</strong> discounts deduct an exact flat amount regardless of fee size.
                </div>
            </div>
        </aside>
    </div>

    @if(auth()->user()->hasPermission('records.write'))
        <div id="add-discount-modal" class="modal-backdrop">
            <div class="modal-panel" style="max-width:480px">
                <header class="modal-header">
                    <h3>Add Fee Discount Rule</h3>
                    <button type="button" class="icon-button" onclick="this.closest('.modal-backdrop').classList.remove('open')">✕</button>
                </header>
                <form method="post" action="{{ route('suite.fees.discounts.store') }}" class="modal-body" style="display:grid;gap:12px;font-size:13px;color:#334155">
                    @csrf
                    @if($school)<input type="hidden" name="school_id" value="{{ $school->id }}">@endif
                    <label>Discount Name *<input type="text" name="name" required placeholder="e.g. Sibling Concession"></label>
                    <div class="form-grid" style="grid-template-columns:1fr 1fr">
                        <label>Code *<input type="text" name="code" required placeholder="e.g. SIBLING-10"></label>
                        <label>Type *
                            <select name="discount_type" required>
                                <option value="Percentage">Percentage (%)</option>
                                <option value="Fixed">Fixed (₹)</option>
                            </select>
                        </label>
                    </div>
                    <label>Amount / Percentage *<input type="number" step="0.01" min="0.01" name="value" required placeholder="e.g. 10 or 500"></label>
                    <button type="submit" class="button" style="background:#4f46e5;color:#fff;justify-content:center">Save Discount Rule</button>
                </form>
            </div>
        </div>

        <div id="edit-discount-modal" class="modal-backdrop">
            <div class="modal-panel" style="max-width:480px">
                <header class="modal-header">
                    <h3>Edit Fee Discount Rule</h3>
                    <button type="button" class="icon-button" onclick="this.closest('.modal-backdrop').classList.remove('open')">✕</button>
                </header>
                <form id="edit-discount-form" method="post" action="" class="modal-body" style="display:grid;gap:12px;font-size:13px;color:#334155">
                    @csrf
                    <label>Discount Name *<input type="text" name="name" id="edit-disc-name" required></label>
                    <div class="form-grid" style="grid-template-columns:1fr 1fr">
                        <label>Code *<input type="text" name="code" id="edit-disc-code" required></label>
                        <label>Type *
                            <select name="discount_type" id="edit-disc-type" required>
                                <option value="Percentage">Percentage (%)</option>
                                <option value="Fixed">Fixed (₹)</option>
                            </select>
                        </label>
                    </div>
                    <label>Amount / Percentage *<input type="number" step="0.01" min="0.01" name="value" id="edit-disc-value" required></label>
                    <button type="submit" class="button" style="background:#4f46e5;color:#fff;justify-content:center">Update Discount Rule</button>
                </form>
            </div>
        </div>
        <script>
            window.openEditDiscountModal = function (id, name, code, type, value) {
                var form = document.getElementById('edit-discount-form');
                if (!form) return;
                form.action = @json(url('/suite/fees/discounts')) + '/' + id + '/update';
                document.getElementById('edit-disc-name').value = name;
                document.getElementById('edit-disc-code').value = code;
                document.getElementById('edit-disc-type').value = type;
                document.getElementById('edit-disc-value').value = value;
                document.getElementById('edit-discount-modal').classList.add('open');
            };
        </script>
    @endif

@elseif($tab === 'types')
    @php
        $typeTotalBilled = (float) $feeTypesSummary->sum('total_amount');
        $typeTotalPaid = (float) $feeTypesSummary->sum('paid_amount');
        $typeTotalDue = (float) $feeTypesSummary->sum('due_amount');
    @endphp
    <div class="page-heading" style="margin-bottom:14px;align-items:center">
        <div><h2 style="margin:0;font-size:20px;font-weight:700;color:#0f172a">Fee Types</h2></div>
        <div class="heading-actions" style="gap:8px">
            <button type="button" class="button secondary" onclick="document.getElementById('how-fee-types-modal').classList.add('open')">
                <x-erp-icon name="info"/> How Fee Types Work
            </button>
            <a href="{{ route('erp.export', 'fees') }}" class="button secondary">
                <x-erp-icon name="download"/> Export CSV
            </a>
            @if(auth()->user()->hasPermission('records.write'))
                <a href="{{ route('suite.fees.workspace', ['tab' => 'import']) }}" class="button secondary">
                    <x-erp-icon name="upload"/> Import
                </a>
                <a href="{{ route('suite.fees.workspace', ['tab' => 'assign']) }}" class="button" style="background:#4f46e5;color:#fff">
                    + Add New Fee Type
                </a>
            @endif
        </div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:12px;margin-bottom:16px">
        <div class="card card-body" style="border-left:4px solid #4f46e5;padding:12px 16px">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--muted)">Fee Types</div>
            <div style="font-size:22px;font-weight:800;color:#4f46e5;margin-top:2px">{{ number_format($feeTypesSummary->count()) }}</div>
        </div>
        <div class="card card-body" style="border-left:4px solid #0891b2;padding:12px 16px">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--muted)">Total Billed</div>
            <div style="font-size:22px;font-weight:800;color:#0891b2;margin-top:2px">₹{{ number_format($typeTotalBilled, 2) }}</div>
        </div>
        <div class="card card-body" style="border-left:4px solid #16a34a;padding:12px 16px">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--muted)">Collected</div>
            <div style="font-size:22px;font-weight:800;color:#16a34a;margin-top:2px">₹{{ number_format($typeTotalPaid, 2) }}</div>
        </div>
        <div class="card card-body" style="border-left:4px solid #dc2626;padding:12px 16px">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--muted)">Pending</div>
            <div style="font-size:22px;font-weight:800;color:#dc2626;margin-top:2px">₹{{ number_format($typeTotalDue, 2) }}</div>
        </div>
    </div>

    <section class="card">
        <header class="card-header" style="min-height:50px">
            <div style="display:flex;align-items:center;gap:8px">
                <x-erp-icon name="receipt"/>
                <h2 style="margin:0;font-size:15px">Fee Types ({{ $feeTypesSummary->count() }})</h2>
            </div>
            <span class="badge" style="background:#eef2ff;color:#4f46e5">{{ number_format($feeTypesSummary->count()) }} types</span>
        </header>

        <x-erp-datatable-toolbar table-id="fee-types-table" placeholder="Search fee types..." />

        <div class="table-wrap">
            <table id="fee-types-table">
                <thead>
                    <tr>
                        <th style="width:48px">#</th>
                        <th>NAME</th>
                        <th>FEE CODE</th>
                        <th>SUMMARY</th>
                        <th style="text-align:right">COLLECTED</th>
                        <th style="text-align:right">PENDING</th>
                        <th style="text-align:right;width:190px">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($feeTypesSummary as $idx => $ft)
                        @php $discAmt = (float) ($ft->discount_amount ?? 0); @endphp
                        <tr>
                            <td style="color:#64748b">{{ $idx + 1 }}</td>
                            <td><strong style="color:#0f172a">{{ $ft->name }}</strong></td>
                            <td><span class="badge cyan">{{ strtoupper(\Illuminate\Support\Str::slug($ft->name, '_')) }}</span></td>
                            <td style="color:#64748b;font-size:12.5px">
                                ₹{{ number_format((float) $ft->total_amount, 2) }} billed across {{ $ft->item_count }} item(s)
                                @if($discAmt > 0)
                                    <small style="display:block;color:#0891b2;font-size:10.5px">Discounts: ₹{{ number_format($discAmt, 2) }}</small>
                                @endif
                            </td>
                            <td style="text-align:right;font-weight:600;color:#16a34a">₹{{ number_format((float) $ft->paid_amount, 2) }}</td>
                            <td style="text-align:right;font-weight:600;color:{{ ($ft->due_amount ?? 0) > 0 ? '#dc2626' : '#94a3b8' }}">₹{{ number_format((float) $ft->due_amount, 2) }}</td>
                            <td style="text-align:right;white-space:nowrap">
                                <div class="row-actions" style="justify-content:flex-end;gap:8px">
                                    <a class="text-link" href="{{ route('suite.fees.workspace', ['tab' => 'due', 'q' => $ft->name]) }}" style="font-size:12px;color:#d97706">Dues</a>
                                    <a class="text-link" href="{{ route('suite.fees.workspace', ['tab' => 'transactions', 'q' => $ft->name]) }}" style="font-size:12px">Transactions →</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty">No fee types found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div id="how-fee-types-modal" class="modal-backdrop">
        <div class="modal-panel" style="max-width:520px">
            <header class="modal-header">
                <h3>How Fee Types Work</h3>
                <button type="button" class="icon-button" onclick="this.closest('.modal-backdrop').classList.remove('open')">✕</button>
            </header>
            <div class="modal-body" style="display:grid;gap:8px;font-size:13px;color:#334155;line-height:1.55">
                <div><strong>Fee Types</strong> represent individual billing heads such as Tuition Fee, Admission Fee, Transport Fee, and Lab Fee.</div>
                <div>Each Fee Type is automatically assigned a standardized code for exports, challans, and bulk CSV imports.</div>
            </div>
        </div>
    </div>
@endif
