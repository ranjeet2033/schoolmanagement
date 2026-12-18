@extends('erp.layout')
@section('title', 'Add New School')
@section('content')
<div class="page-heading">
    <div>
        <h1>Add New School</h1>
        <p>Provision a new tenant — school, admin account &amp; subscription in one step</p>
    </div>
    <div class="heading-actions">
        <a href="{{ route('platform.schools') }}" class="button secondary">← Back to Schools</a>
    </div>
</div>

<form method="post" action="{{ route('platform.schools.store') }}" enctype="multipart/form-data" class="provision-grid">
    @csrf
    <div class="provision-main">
        {{-- Step 1: School & Admin Details --}}
        <section class="card provision-card">
            <div class="provision-head">
                <span class="step-badge">1</span>
                <div>
                    <h2>School &amp; Admin Details</h2>
                    <p>The school's name and the person who will run it.</p>
                </div>
            </div>
            <div class="provision-fields">
                <label class="prov-field">
                    <span>SCHOOL NAME <em>*</em></span>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Sunrise International School">
                </label>
                <label class="prov-field">
                    <span>SCHOOL ADMIN NAME <em>*</em></span>
                    <input type="text" name="admin_name" value="{{ old('admin_name') }}" required placeholder="Full name of the principal / owner">
                </label>
                <label class="prov-field">
                    <span>SCHOOL ADMIN EMAIL <em>*</em></span>
                    <input type="email" name="email" value="{{ old('email') }}" required placeholder="Login credentials go to this address">
                </label>
                <label class="prov-field">
                    <span>SCHOOL / ADMIN MOBILE NUMBER</span>
                    <input type="text" name="mobile" value="{{ old('mobile') }}" placeholder="e.g. +91 98765 43210">
                </label>
            </div>
        </section>

        {{-- Step 2: Subscription --}}
        <section class="card provision-card">
            <div class="provision-head">
                <span class="step-badge">2</span>
                <div>
                    <h2>Subscription</h2>
                    <p>Pick the plan and the initial billing period.</p>
                </div>
            </div>
            <div class="provision-fields">
                <label class="prov-field">
                    <span>SUBSCRIPTION PLAN <em>*</em></span>
                    <select name="plan_id" id="prov-plan" required>
                        <option value="" data-monthly="0" data-yearly="0">— Select a plan —</option>
                        @foreach($plans as $plan)
                            @php
                                $mPrice = (float) ($plan->monthly_price ?? $plan->price ?? 0);
                                $yPrice = (float) ($plan->yearly_price ?? ($mPrice * 12));
                            @endphp
                            <option value="{{ $plan->id }}" data-monthly="{{ $mPrice }}" data-yearly="{{ $yPrice }}" @selected(old('plan_id') == $plan->id)>
                                {{ $plan->name }} (₹{{ number_format($plan->price) }} / {{ $plan->billing_cycle }})
                            </option>
                        @endforeach
                    </select>
                </label>
                <div class="prov-field">
                    <span>INITIAL SUBSCRIPTION PERIOD <em>*</em></span>
                    <div class="period-toggle" role="radiogroup" aria-label="Initial subscription period">
                        <label class="period-pill">
                            <input type="radio" name="billing_period" value="monthly" @checked(old('billing_period', 'monthly') === 'monthly')>
                            <span><x-erp-icon name="calendar" style="width:14px;height:14px"/> Monthly</span>
                        </label>
                        <label class="period-pill">
                            <input type="radio" name="billing_period" value="yearly" @checked(old('billing_period') === 'yearly')>
                            <span><x-erp-icon name="calendar" style="width:14px;height:14px"/> Yearly</span>
                        </label>
                    </div>
                </div>
                <label class="prov-field" style="grid-column:1/-1;max-width:360px">
                    <span>CUSTOM EXPIRATION DATE <small style="font-weight:500;text-transform:none">(optional)</small></span>
                    <input type="date" name="subscription_ends_at" value="{{ old('subscription_ends_at') }}">
                    <small class="prov-help">Leave empty to auto-calculate from the Monthly/Yearly choice. Set a date to override.</small>
                </label>
            </div>
        </section>

        {{-- Step 3: Onboarding --}}
        <section class="card provision-card">
            <div class="provision-head">
                <span class="step-badge">3</span>
                <div>
                    <h2>Onboarding <small style="font-weight:500;color:var(--muted)">(optional)</small></h2>
                    <p>Pre-seed the new school with a ready-made academic structure.</p>
                </div>
            </div>
            <div class="provision-fields" style="grid-template-columns:1fr">
                <label class="prov-field">
                    <span>ONBOARDING TEMPLATE</span>
                    <select name="onboarding_template">
                        <option value="">— None (admin sets up manually) —</option>
                        <option value="cbse-k12" @selected(old('onboarding_template') === 'cbse-k12')>CBSE K-12 Standard (Classes 1–12, Subjects &amp; Fee Heads)</option>
                        <option value="icse-k10" @selected(old('onboarding_template') === 'icse-k10')>ICSE Academy (Nursery–10, Labs &amp; Assessments)</option>
                        <option value="state-board" @selected(old('onboarding_template') === 'state-board')>State Board School (Primary &amp; Secondary)</option>
                        @foreach($templates as $tpl)
                            <option value="tpl-{{ $tpl->id }}" @selected(old('onboarding_template') === 'tpl-'.$tpl->id)>{{ $tpl->title }} ({{ $tpl->category }})</option>
                        @endforeach
                    </select>
                    <small class="prov-help">Pre-seeds classes, subjects, grades and fee types; the school inherits the template's region. Leave as "None" to let the school admin run the onboarding wizard themselves.</small>
                </label>
            </div>
        </section>

        {{-- Step 4: Billing --}}
        <section class="card provision-card">
            <div class="provision-head">
                <span class="step-badge">4</span>
                <div>
                    <h2>Billing</h2>
                    <p>Record what this school is charged and what has been paid. The school goes live either way.</p>
                </div>
            </div>
            <div style="padding:14px 20px 20px">
                <div class="prov-field">
                    <span>PAYMENT <em>*</em></span>
                    <div class="payment-cards" role="radiogroup" aria-label="Payment status">
                        <label class="payment-card">
                            <input type="radio" name="payment_status" value="paid" @checked(old('payment_status', 'paid') === 'paid')>
                            <strong>Paid in full</strong>
                            <small>Money already received for this period.</small>
                        </label>
                        <label class="payment-card">
                            <input type="radio" name="payment_status" value="part_paid" @checked(old('payment_status') === 'part_paid')>
                            <strong>Part paid</strong>
                            <small>Some received; the rest stays due on the invoice.</small>
                        </label>
                        <label class="payment-card">
                            <input type="radio" name="payment_status" value="unpaid" @checked(old('payment_status') === 'unpaid')>
                            <strong>Not paid yet</strong>
                            <small>Invoice now, collect later. The school still goes live.</small>
                        </label>
                        <label class="payment-card">
                            <input type="radio" name="payment_status" value="complimentary" @checked(old('payment_status') === 'complimentary')>
                            <strong>Complimentary (free)</strong>
                            <small>Free. A ₹0 invoice is kept so there is a record.</small>
                        </label>
                        <label class="payment-card">
                            <input type="radio" name="payment_status" value="no_bill" @checked(old('payment_status') === 'no_bill')>
                            <strong>Don't bill now</strong>
                            <small>No invoice now. You can bill later from Billing → Invoices.</small>
                        </label>
                    </div>
                </div>

                {{-- Dynamic Billing Workspace (Hidden when "Don't bill now" is selected) --}}
                <div id="billing-details-panel" class="billing-workspace">
                    <div class="billing-split">
                        <div class="billing-left">
                            <div class="billing-row-2">
                                <label class="prov-field">
                                    <span>CHARGE</span>
                                    <select name="charge_mode" id="prov-charge-mode">
                                        <option value="plan" @selected(old('charge_mode', 'plan') === 'plan')>Plan price for the period</option>
                                        <option value="custom" @selected(old('charge_mode') === 'custom')>Custom amount</option>
                                    </select>
                                </label>
                                <label class="prov-field" id="prov-custom-price-wrap" hidden>
                                    <span>CUSTOM PRICE (₹)</span>
                                    <input type="number" step="0.01" min="0" name="custom_price" id="prov-custom-price" value="{{ old('custom_price', 0) }}">
                                </label>
                            </div>

                            {{-- Complimentary Reason --}}
                            <div id="prov-complimentary-wrap" hidden style="margin-top:12px">
                                <label class="prov-field">
                                    <span>WHY IS IT FREE? <em>*</em></span>
                                    <input type="text" name="complimentary_reason" value="{{ old('complimentary_reason') }}" placeholder="e.g. Pilot school, 3-month trial agreement">
                                </label>
                            </div>

                            {{-- Discount Row (Paid / Part Paid / Unpaid) --}}
                            <div id="prov-discount-wrap" class="billing-row-2" style="margin-top:12px">
                                <label class="prov-field">
                                    <span>DISCOUNT (₹)</span>
                                    <input type="number" step="0.01" min="0" name="discount_amount" id="prov-discount" value="{{ old('discount_amount', 0) }}">
                                </label>
                                <label class="prov-field">
                                    <span>DISCOUNT REASON</span>
                                    <input type="text" name="discount_reason" value="{{ old('discount_reason') }}" placeholder="Needed if there is a discount">
                                </label>
                            </div>

                            <label class="prov-field" style="margin-top:12px">
                                <span>TAX TREATMENT</span>
                                <select name="tax_treatment" id="prov-tax">
                                    <option value="none" @selected(old('tax_treatment', 'none') === 'none')>Platform default (No Tax)</option>
                                    <option value="gst_exclusive" @selected(old('tax_treatment') === 'gst_exclusive')>GST 18% (Exclusive)</option>
                                    <option value="gst_inclusive" @selected(old('tax_treatment') === 'gst_inclusive')>GST 18% (Inclusive)</option>
                                </select>
                            </label>

                            <div class="billing-subhead">SCHOOL'S BILLING DETAILS <small>(OPTIONAL, PRINTED ON THE INVOICE)</small></div>
                            <div class="billing-row-2" style="grid-template-columns:1.4fr 0.6fr">
                                <label class="prov-field">
                                    <span>LEGAL NAME</span>
                                    <input type="text" name="legal_name" value="{{ old('legal_name') }}" placeholder="Same as the school name">
                                </label>
                                <label class="prov-field">
                                    <span>COUNTRY</span>
                                    <input type="text" name="country" value="{{ old('country', 'IN') }}" maxlength="10">
                                </label>
                            </div>
                            <div class="billing-row-2" style="margin-top:10px">
                                <label class="prov-field">
                                    <span>STATE (FOR GST)</span>
                                    <select name="gst_state">
                                        @foreach(['Chhattisgarh', 'Delhi', 'Gujarat', 'Karnataka', 'Maharashtra', 'Meghalaya', 'Rajasthan', 'Tamil Nadu', 'Telangana', 'Uttar Pradesh', 'West Bengal'] as $st)
                                            <option value="{{ $st }}" @selected(old('gst_state', 'Meghalaya') === $st)>{{ $st }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="prov-field">
                                    <span>GSTIN / VAT NO.</span>
                                    <input type="text" name="gstin" value="{{ old('gstin') }}" placeholder="IF REGISTERED">
                                </label>
                            </div>
                        </div>

                        {{-- Live Invoice Preview Card --}}
                        <div class="invoice-preview-card">
                            <span class="inv-label">INVOICE</span>
                            <div class="inv-line">
                                <span>Price</span>
                                <span id="inv-price">₹0.00</span>
                            </div>
                            <div class="inv-line" id="inv-discount-row" hidden>
                                <span id="inv-discount-label">Discount</span>
                                <span id="inv-discount-val">-₹0.00</span>
                            </div>
                            <div class="inv-line" id="inv-tax-row" hidden>
                                <span>GST (18%)</span>
                                <span id="inv-tax-val">₹0.00</span>
                            </div>
                            <div class="inv-total-row">
                                <strong>Total</strong>
                                <strong id="inv-total">₹0.00</strong>
                            </div>
                            <div id="inv-paid-note" class="inv-note">Recorded as fully paid.</div>
                            <div id="inv-part-rows" hidden>
                                <div class="inv-line muted">
                                    <span>Received</span>
                                    <span id="inv-received">₹0.00</span>
                                </div>
                                <div class="inv-line strong">
                                    <span>Balance due</span>
                                    <span id="inv-balance">₹0.00</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Payment Receipt Fields (Paid / Part Paid) --}}
                    <div id="prov-receipt-wrap" class="billing-receipt-area">
                        <div class="billing-row-4">
                            <label class="prov-field" id="prov-amount-received-wrap" hidden>
                                <span>AMOUNT RECEIVED (₹)</span>
                                <input type="number" step="0.01" min="0" name="paid_amount" id="prov-paid-amount" value="{{ old('paid_amount') }}" placeholder="0.00">
                            </label>
                            <label class="prov-field">
                                <span>PAID BY</span>
                                <select name="payment_method">
                                    @foreach(['Bank transfer', 'UPI', 'Cash', 'Cheque', 'Card / Online'] as $pm)
                                        <option value="{{ $pm }}" @selected(old('payment_method', 'Bank transfer') === $pm)>{{ $pm }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="prov-field">
                                <span>REFERENCE</span>
                                <input type="text" name="payment_reference" value="{{ old('payment_reference') }}" placeholder="UTR / cheque no.">
                            </label>
                            <label class="prov-field">
                                <span>RECEIVED ON</span>
                                <input type="date" name="received_on" value="{{ old('received_on', now()->toDateString()) }}">
                            </label>
                        </div>
                        <div class="prov-field" style="margin-top:10px;max-width:320px">
                            <span>PROOF <small style="font-weight:500;text-transform:none">(optional · jpg, png, pdf · 5 mb)</small></span>
                            <input type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.pdf" style="padding:6px">
                        </div>
                    </div>

                    {{-- Balance Due In (Part Paid / Not Paid Yet) --}}
                    <div id="prov-due-wrap" hidden style="margin-top:12px;max-width:220px">
                        <label class="prov-field">
                            <span>BALANCE DUE IN</span>
                            <div class="due-days-wrap">
                                <input type="number" min="1" max="365" name="due_days" value="{{ old('due_days', 15) }}">
                                <span>days</span>
                            </div>
                        </label>
                    </div>
                </div>
            </div>
        </section>

        {{-- Bottom Submit Bar --}}
        <section class="card provision-submit-bar">
            <span class="prov-submit-note"><x-erp-icon name="alert" style="width:16px;height:16px;color:#64748b"/> The admin account is created instantly with a generated password.</span>
            <button type="submit" class="button provision-submit-btn"><x-erp-icon name="plus"/> Create School</button>
        </section>
    </div>

    {{-- Right Sidebar Info Cards --}}
    <aside class="provision-aside">
        <section class="card provision-info-card">
            <h3>WHAT HAPPENS WHEN YOU CLICK CREATE</h3>
            <ul class="prov-info-list">
                <li>
                    <x-erp-icon name="school" style="color:#4f46e5"/>
                    <div><strong>A new tenant is provisioned</strong> — the school gets its own isolated space with a unique URL slug.</div>
                </li>
                <li>
                    <x-erp-icon name="user" style="color:#4f46e5"/>
                    <div><strong>The admin account is created</strong> — with a secure generated password sent to the admin email.</div>
                </li>
                <li>
                    <x-erp-icon name="check" style="color:#4f46e5"/>
                    <div><strong>The plan is activated</strong> — and the expiry date is set from the billing period you chose.</div>
                </li>
                <li>
                    <x-erp-icon name="layers" style="color:#4f46e5"/>
                    <div><strong>Onboarding template (if chosen)</strong> — pre-fills classes, subjects, grades and fee types so the school starts ready-to-use.</div>
                </li>
                <li>
                    <x-erp-icon name="file" style="color:#4f46e5"/>
                    <div><strong>An invoice is issued</strong> — (unless you choose "Don't bill now"), with any payment you received recorded against it.</div>
                </li>
            </ul>
        </section>

        <section class="card provision-info-card">
            <h3>AFTER CREATION</h3>
            <ul class="prov-info-list">
                <li>
                    <x-erp-icon name="globe" style="color:#0284c7"/>
                    <div>Open the school's <strong>Edit</strong> page to attach a <strong>custom domain</strong>, pick a login design and set feature switches.</div>
                </li>
                <li>
                    <x-erp-icon name="settings" style="color:#0284c7"/>
                    <div>Configure <strong>mobile app branding</strong> (logo &amp; colors) from the same Edit page.</div>
                </li>
            </ul>
        </section>
    </aside>
</form>

<script>
(() => {
    const planSel = document.getElementById('prov-plan');
    const chargeSel = document.getElementById('prov-charge-mode');
    const customWrap = document.getElementById('prov-custom-price-wrap');
    const customInput = document.getElementById('prov-custom-price');
    const discountInput = document.getElementById('prov-discount');
    const taxSel = document.getElementById('prov-tax');
    const paidAmtInput = document.getElementById('prov-paid-amount');
    const billingPanel = document.getElementById('billing-details-panel');
    const compWrap = document.getElementById('prov-complimentary-wrap');
    const discWrap = document.getElementById('prov-discount-wrap');
    const receiptWrap = document.getElementById('prov-receipt-wrap');
    const amtRecWrap = document.getElementById('prov-amount-received-wrap');
    const dueWrap = document.getElementById('prov-due-wrap');

    const fmt = (n) => '₹' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function updateBilling() {
        const payMode = document.querySelector('input[name="payment_status"]:checked')?.value || 'paid';
        const period = document.querySelector('input[name="billing_period"]:checked')?.value || 'monthly';

        billingPanel.hidden = (payMode === 'no_bill');
        if (payMode === 'no_bill') return;

        customWrap.hidden = (chargeSel.value !== 'custom');
        compWrap.hidden = (payMode !== 'complimentary');
        discWrap.hidden = (payMode === 'complimentary');
        receiptWrap.hidden = !['paid', 'part_paid'].includes(payMode);
        amtRecWrap.hidden = (payMode !== 'part_paid');
        dueWrap.hidden = !['part_paid', 'unpaid'].includes(payMode);

        const opt = planSel.selectedOptions[0];
        let basePrice = chargeSel.value === 'custom'
            ? parseFloat(customInput.value || '0')
            : parseFloat(opt?.dataset[period] || '0');

        let discount = payMode === 'complimentary'
            ? basePrice
            : Math.min(parseFloat(discountInput.value || '0'), basePrice);

        let subtotal = Math.max(0, basePrice - discount);
        let tax = 0;
        if (taxSel.value === 'gst_exclusive') tax = subtotal * 0.18;
        else if (taxSel.value === 'gst_inclusive') tax = subtotal - (subtotal / 1.18);

        let total = taxSel.value === 'gst_exclusive' ? subtotal + tax : subtotal;

        document.getElementById('inv-price').textContent = fmt(basePrice);
        const discRow = document.getElementById('inv-discount-row');
        discRow.hidden = discount <= 0;
        document.getElementById('inv-discount-label').textContent = payMode === 'complimentary' ? 'Complimentary' : 'Discount';
        document.getElementById('inv-discount-val').textContent = '-' + fmt(discount);

        const taxRow = document.getElementById('inv-tax-row');
        taxRow.hidden = tax <= 0;
        document.getElementById('inv-tax-val').textContent = fmt(tax);

        document.getElementById('inv-total').textContent = fmt(total);

        const paidNote = document.getElementById('inv-paid-note');
        const partRows = document.getElementById('inv-part-rows');
        if (payMode === 'paid') {
            paidNote.hidden = false;
            paidNote.textContent = 'Recorded as fully paid.';
            partRows.hidden = true;
        } else if (payMode === 'complimentary') {
            paidNote.hidden = true;
            partRows.hidden = true;
        } else {
            paidNote.hidden = true;
            partRows.hidden = false;
            const rec = payMode === 'part_paid' ? Math.min(parseFloat(paidAmtInput.value || '0'), total) : 0;
            document.getElementById('inv-received').textContent = fmt(rec);
            document.getElementById('inv-balance').textContent = fmt(Math.max(0, total - rec));
        }
    }

    [planSel, chargeSel, customInput, discountInput, taxSel, paidAmtInput].forEach(el => {
        el?.addEventListener('input', updateBilling);
        el?.addEventListener('change', updateBilling);
    });
    document.querySelectorAll('input[name="payment_status"], input[name="billing_period"]').forEach(el => {
        el.addEventListener('change', updateBilling);
    });
    updateBilling();
})();
</script>
@endsection
