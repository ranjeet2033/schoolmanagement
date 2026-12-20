@if($tab === 'groups')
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

    <section class="card">
        <header class="card-header" style="min-height:50px">
            <div style="display:flex;align-items:center;gap:8px">
                <x-erp-icon name="fees"/>
                <h2 style="margin:0;font-size:15px">Fee Groups</h2>
            </div>
            <div class="row-actions" style="gap:4px">
                <span class="page-pill active" style="background:#eef2ff;color:#4f46e5;border-color:#c7d2fe"><x-erp-icon name="list"/></span>
                <span class="page-pill"><x-erp-icon name="grid"/></span>
            </div>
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
                        <th style="text-align:right;width:130px">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($feeTypesSummary as $idx => $ft)
                        @php $perStudentAmt = $ft->item_count > 0 ? ($ft->total_amount / $ft->item_count) : $ft->total_amount; @endphp
                        <tr>
                            <td style="color:#64748b">{{ $idx + 1 }}</td>
                            <td><strong style="color:#0f172a">{{ $ft->name }}</strong></td>
                            <td>
                                <div style="font-size:12.5px;color:#1e293b">
                                    <strong>{{ $ft->name }}:</strong> ₹{{ number_format($perStudentAmt, 2) }}
                                </div>
                                <div style="font-size:11px;color:#64748b;margin-top:2px">
                                    Assigned: {{ $ft->item_count }} student(s) | Collected: ₹{{ number_format($ft->paid_amount, 2) }} | Pending: ₹{{ number_format($ft->due_amount, 2) }}
                                </div>
                            </td>
                            <td style="text-align:right;font-weight:700;color:#0f172a">₹{{ number_format($ft->total_amount, 2) }}</td>
                            <td style="text-align:right">
                                <div class="row-actions" style="justify-content:flex-end;gap:4px">
                                    <a href="{{ route('suite.fees.workspace', ['tab' => 'assign']) }}" title="Assign to Students" style="display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:5px;color:#475569;text-decoration:none"><x-erp-icon name="users"/></a>
                                    <a href="{{ route('suite.fees.workspace', ['tab' => 'carry-forward', 'fee_group' => $ft->name]) }}" title="Bulk Entry / Carry Forward" style="display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:5px;color:#475569;text-decoration:none"><x-erp-icon name="receipt"/></a>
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
    <div style="display:flex;justify-content:flex-end;margin-bottom:12px">
        <button type="button" class="button" style="background:#4f46e5;color:#fff" onclick="document.getElementById('add-discount-modal').classList.add('open')">
            + Add New Discount
        </button>
    </div>

    <div class="grid-sidebar" style="align-items:start">
        <section class="card">
            <header class="card-header" style="min-height:50px">
                <div style="display:flex;align-items:center;gap:8px">
                    <span style="font-weight:800;color:#4f46e5">%</span>
                    <h2 style="margin:0;font-size:15px">Fees Discounts</h2>
                </div>
                <div class="row-actions" style="gap:4px">
                    <span class="page-pill active" style="background:#eef2ff;color:#4f46e5;border-color:#c7d2fe"><x-erp-icon name="list"/></span>
                    <span class="page-pill"><x-erp-icon name="grid"/></span>
                </div>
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
                                <td style="text-align:right">
                                    <a href="{{ route('suite.fees.workspace', ['tab' => 'collect', 'discount_id' => $d->id]) }}" class="text-link" style="font-size:12px">Apply →</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty">No fee discount rules configured for this school yet. Click <strong>+ Add New Discount</strong> to create one.</td></tr>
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
                <div>• <strong>Assign it</strong> — go to <strong>Collect Fees</strong> and apply this discount to specific students.</div>
                <div>• <strong>Auto calculation</strong> — when you collect fees, the system deducts it from the total bill automatically.</div>
                <div style="background:#fefce8;border:1px solid #fde68a;color:#854d0e;padding:10px 12px;border-radius:8px;font-size:12px">
                    <strong>⚠ Percentage (%)</strong> discounts scale with the total fee, while <strong>Fixed</strong> discounts deduct an exact flat amount regardless of fee size.
                </div>
            </div>
        </aside>
    </div>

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

@elseif($tab === 'types')
    <div class="page-heading" style="margin-bottom:14px;align-items:center">
        <div><h2 style="margin:0;font-size:20px;font-weight:700;color:#0f172a">Fee Types</h2></div>
        <div class="heading-actions" style="gap:8px">
            <button type="button" class="button secondary" onclick="document.getElementById('how-fee-types-modal').classList.add('open')">
                <x-erp-icon name="info"/> How Fee Types Work
            </button>
            <a href="{{ route('suite.fees.workspace', ['tab' => 'import']) }}" class="button secondary">
                <x-erp-icon name="upload"/> Import
            </a>
            <a href="{{ route('erp.export', 'fees') }}" class="button secondary">
                <x-erp-icon name="download"/> Export Template
            </a>
            <a href="{{ route('suite.fees.workspace', ['tab' => 'assign']) }}" class="button" style="background:#4f46e5;color:#fff">
                + Add New Fee Type
            </a>
        </div>
    </div>

    <section class="card">
        <header class="card-header" style="min-height:50px">
            <div style="display:flex;align-items:center;gap:8px">
                <x-erp-icon name="receipt"/>
                <h2 style="margin:0;font-size:15px">Fee Types ({{ $feeTypesSummary->count() }})</h2>
            </div>
            <div class="row-actions" style="gap:4px">
                <span class="page-pill active" style="background:#eef2ff;color:#4f46e5;border-color:#c7d2fe"><x-erp-icon name="list"/></span>
                <span class="page-pill"><x-erp-icon name="grid"/></span>
            </div>
        </header>

        <x-erp-datatable-toolbar table-id="fee-types-table" placeholder="Search fee types..." />

        <div class="table-wrap">
            <table id="fee-types-table">
                <thead>
                    <tr>
                        <th style="width:48px">#</th>
                        <th>NAME</th>
                        <th>FEE CODE</th>
                        <th>DESCRIPTION</th>
                        <th style="text-align:right;width:120px">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($feeTypesSummary as $idx => $ft)
                        <tr>
                            <td style="color:#64748b">{{ $idx + 1 }}</td>
                            <td><strong style="color:#0f172a">{{ $ft->name }}</strong></td>
                            <td><span class="badge cyan">{{ strtoupper(\Illuminate\Support\Str::slug($ft->name, '_')) }}</span></td>
                            <td style="color:#64748b;font-size:12.5px">₹{{ number_format($ft->total_amount, 2) }} billed across {{ $ft->item_count }} item(s)</td>
                            <td style="text-align:right">
                                <a class="text-link" href="{{ route('suite.fees.workspace', ['tab' => 'transactions', 'q' => $ft->name]) }}">Transactions →</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">No fee types found.</td></tr>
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
