@extends('erp.layout')
@section('title', 'Delete plan')
@section('content')
<div class="page-heading">
    <div>
        <h1>Delete plan <em>"{{ $plan->name }}"</em></h1>
        <p>Review schools and billing records on this plan before migrating and removing it.</p>
    </div>
    <div class="heading-actions">
        <a href="{{ route('platform.plans') }}" class="button secondary">← Back to plans</a>
    </div>
</div>

<div class="grid-sidebar" style="align-items:start">
    {{-- Left: What uses this plan --}}
    <section class="card">
        <header class="card-header">
            <div><h2>What uses this plan</h2></div>
        </header>
        <div class="card-body">
            <div class="grid-3" style="gap:12px;margin-bottom:16px;text-align:center">
                <div style="padding:12px;border:1px solid var(--line);border-radius:10px;background:#fff">
                    <strong style="display:block;font-size:28px;color:#dc2626">{{ $schools->count() }}</strong>
                    <small style="color:var(--muted);font-size:12px">Schools on it</small>
                </div>
                <div style="padding:12px;border:1px solid var(--line);border-radius:10px;background:#fff">
                    <strong style="display:block;font-size:28px;color:#d97706">{{ $schools->count() }}</strong>
                    <small style="color:var(--muted);font-size:12px">Subscription records</small>
                </div>
                <div style="padding:12px;border:1px solid var(--line);border-radius:10px;background:#fff">
                    <strong style="display:block;font-size:28px;color:#ca8a04">{{ $invoiceCount }}</strong>
                    <small style="color:var(--muted);font-size:12px">Payment orders</small>
                </div>
            </div>

            <div class="table-wrap" style="max-height:360px;overflow:auto;border:1px solid var(--line);border-radius:10px">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>School</th>
                            <th>Status</th>
                            <th>Subscription ends</th>
                            <th>Overage owed</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($schools as $sch)
                            <tr>
                                <td>{{ $sch->id }}</td>
                                <td><a class="text-link" style="color:#d97706" href="{{ route('platform.schools.edit', $sch->id) }}">{{ $sch->name }}</a></td>
                                <td><span class="status {{ strtolower($sch->status) }}">{{ $sch->status }}</span></td>
                                <td>{{ $sch->subscription_ends_at ? \Illuminate\Support\Carbon::parse($sch->subscription_ends_at)->format('d M Y') : '—' }}</td>
                                <td>—</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty">No schools are currently assigned to this plan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($pendingInvoices > 0)
                <div style="margin-top:14px;background:#facc15;color:#422006;padding:11px 14px;border-radius:8px;font-size:12.5px;font-weight:600;display:flex;align-items:center;gap:8px">
                    <x-erp-icon name="alert" style="width:16px;height:16px;flex:none"/>
                    <span>{{ $pendingInvoices }} payment order(s) on this plan are still pending. If one is paid later, it will activate the replacement plan.</span>
                </div>
            @endif
        </div>
    </section>

    {{-- Right: Delete & Migrate Card --}}
    <section class="card">
        <header class="card-header" style="background:#e11d48;color:#fff">
            <div style="display:flex;align-items:center;gap:8px">
                <x-erp-icon name="trash" style="width:18px;height:18px"/>
                <h2 style="color:#fff">Delete</h2>
            </div>
        </header>
        <form method="post" action="{{ route('platform.plans.delete', $plan->id) }}" class="card-body" style="display:grid;gap:14px">
            @csrf @method('DELETE')

            @if($schools->count() > 0 || $invoiceCount > 0)
                <label style="display:grid;gap:6px;font-size:12.5px;font-weight:700">
                    <span>Move everything to <em style="color:#dc2626;font-style:normal">*</em></span>
                    <select name="replacement_plan_id" required style="min-height:40px;border:1px solid #cbd8e1;border-radius:8px;padding:8px">
                        <option value="">— Choose a replacement plan —</option>
                        @foreach($otherPlans as $op)
                            <option value="{{ $op->id }}">{{ $op->name }} (₹{{ number_format($op->monthly_price > 0 ? $op->monthly_price : $op->price) }})</option>
                        @endforeach
                    </select>
                </label>
                <p style="font-size:12px;color:var(--muted);line-height:1.5;margin:0">
                    {{ $schools->count() }} school(s) and {{ $invoiceCount }} payment order(s) move to this plan. Nothing is deleted except the plan itself. Each school's expiry date is kept.
                </p>
            @else
                <p style="font-size:12.5px;color:var(--muted);line-height:1.5;margin:0">
                    This plan has 0 schools and 0 payment orders. It can be safely deleted.
                </p>
            @endif

            <label style="display:grid;gap:6px;font-size:12.5px;font-weight:700">
                <span>Type <strong>{{ $plan->name }}</strong> to confirm</span>
                <input type="text" name="confirm_name" id="confirm-plan-name" required placeholder="{{ $plan->name }}" style="min-height:40px;border:1px solid #cbd8e1;border-radius:8px;padding:8px">
            </label>

            <button type="submit" id="delete-plan-submit" class="button" style="background:#e11d48;color:#fff;width:100%" disabled>
                ⇄ {{ $schools->count() > 0 ? 'Move schools & delete plan' : 'Delete plan' }}
            </button>
        </form>
    </section>
</div>

<script>
(() => {
    const input = document.getElementById('confirm-plan-name');
    const btn = document.getElementById('delete-plan-submit');
    const target = @json(trim($plan->name));
    input?.addEventListener('input', () => {
        btn.disabled = input.value.trim() !== target;
        btn.style.opacity = btn.disabled ? '0.6' : '1';
    });
    if (btn) btn.style.opacity = '0.6';
})();
</script>
@endsection
