@extends('erp.layout')
@section('title', 'Student Promotion & Undo')
@section('content')
<div class="page-heading">
    <div>
        <h1>Student Promotion &amp; Year Rollover</h1>
        <p>Bulk promote students to the next class with transactional one-click promotion undo.</p>
    </div>
    <div class="heading-actions">
        <a href="{{ route('suite.promotions', ['export' => 'csv']) }}" class="button secondary">Export CSV</a>
        <a href="{{ route('erp.index', 'classes') }}" class="button secondary">Manage Classes</a>
        <a href="{{ route('erp.index', 'students') }}" class="button secondary">Manage Students</a>
    </div>
</div>

@if(session('status'))
    <div class="flash ok" style="margin-bottom:14px">{{ session('status') }}</div>
@endif
@if($errors->any())
    <div class="flash err" style="margin-bottom:14px">{{ $errors->first() }}</div>
@endif

<section class="promo-kpi-grid" style="margin-bottom:16px">
    <div class="card card-body">
        <small class="promo-kpi-label" style="color:#0284c7">ACTIVE CLASSES</small>
        <strong class="promo-kpi-value">{{ number_format($summary['total_classes']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="promo-kpi-label" style="color:#059669">ACTIVE STUDENTS</small>
        <strong class="promo-kpi-value" style="color:#059669">{{ number_format($summary['active_students']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="promo-kpi-label" style="color:#7c3aed">ACTIVE PROMOTIONS</small>
        <strong class="promo-kpi-value" style="color:#7c3aed">{{ number_format($summary['active_batches']) }}</strong>
    </div>
    <div class="card card-body">
        <small class="promo-kpi-label" style="color:#d97706">STUDENTS PROMOTED</small>
        <strong class="promo-kpi-value" style="color:#d97706">{{ number_format($summary['students_promoted']) }}</strong>
    </div>
</section>

<section class="card" style="margin-bottom:16px">
    <header class="card-header">
        <div>
            <h2>Promote Class</h2>
            <small style="color:var(--muted)">Select source and target classes within the same school</small>
        </div>
    </header>
    @if($classes->count() < 2)
        <div class="card-body" style="text-align:center;padding:24px 16px">
            <p style="color:var(--muted);margin:0 0 12px">At least two classes are required to promote students.</p>
            <a href="{{ route('erp.index', 'classes') }}" class="button btn-cyan">Create Classes First</a>
        </div>
    @else
        <form method="post" action="{{ route('suite.promotions.store') }}" class="card-body">
            @csrf
            <div class="promo-form-grid">
                <label>School *
                    <select name="school_id" id="promo-school" required>
                        @foreach($schools as $s)
                            <option value="{{ $s->id }}" @selected((int) old('school_id') === (int) $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>From Class *
                    <select name="from_class_id" id="promo-from" required>
                        @foreach($classes as $c)
                            <option value="{{ $c->id }}" data-school="{{ $c->school_id }}" @selected((int) old('from_class_id') === (int) $c->id)>
                                {{ $c->name }} ({{ $c->student_count }} {{ \Illuminate\Support\Str::plural('student', $c->student_count) }})
                            </option>
                        @endforeach
                    </select>
                </label>
                <label>To Class *
                    <select name="to_class_id" id="promo-to" required>
                        @foreach($classes as $idx => $c)
                            <option value="{{ $c->id }}" data-school="{{ $c->school_id }}" @selected((int) old('to_class_id') === (int) $c->id || (!old('to_class_id') && $idx === 1))>
                                {{ $c->name }} ({{ $c->student_count }} {{ \Illuminate\Support\Str::plural('student', $c->student_count) }})
                            </option>
                        @endforeach
                    </select>
                </label>
                <div style="display:flex;align-items:end">
                    <button type="submit" class="button btn-orange" style="width:100%">Promote All Active Students</button>
                </div>
            </div>
        </form>
    @endif
</section>

<section class="card">
    <header class="card-header">
        <div>
            <h2>Promotion History (Undoable)</h2>
            <small style="color:var(--muted)">Latest promotion batches can be rolled back if needed</small>
        </div>
    </header>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>From Class</th>
                    <th>To Class</th>
                    <th>Students</th>
                    <th>Promoted By</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($history as $h)
                    <tr>
                        <td>
                            {{ $h->from_class }}
                            @if(!empty($h->school_name))
                                <div style="font-size:11px;color:var(--muted)">{{ $h->school_name }}</div>
                            @endif
                        </td>
                        <td><strong>{{ $h->to_class }}</strong></td>
                        <td><span class="badge cyan">{{ $h->student_count }}</span></td>
                        <td>{{ $h->promoted_by }}</td>
                        <td>{{ \Illuminate\Support\Carbon::parse($h->created_at)->format('d M, Y H:i') }}</td>
                        <td>
                            @if($h->undone_at)
                                <span class="badge gray">Undone</span>
                            @else
                                <span class="badge green">Active</span>
                            @endif
                        </td>
                        <td>
                            @if($h->undone_at)
                                <span style="color:var(--muted);font-size:12px">{{ \Illuminate\Support\Carbon::parse($h->undone_at)->format('d M, Y') }}</span>
                            @else
                                <form method="post" action="{{ route('suite.promotions.undo', $h->id) }}" onsubmit="return confirm('Undo this promotion batch?')">
                                    @csrf
                                    <button type="submit" class="button danger" style="min-height:28px;padding:3px 9px;font-size:11px">Undo Promotion</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty">No promotions recorded yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<script>
(function(){
    var schoolSel = document.getElementById('promo-school');
    var fromSel = document.getElementById('promo-from');
    var toSel = document.getElementById('promo-to');
    if (!schoolSel || !fromSel || !toSel) return;

    function syncClasses() {
        var sid = schoolSel.value;
        [fromSel, toSel].forEach(function(sel) {
            var visible = [];
            Array.from(sel.options).forEach(function(opt) {
                var ok = opt.dataset.school === sid;
                opt.hidden = !ok;
                opt.disabled = !ok;
                if (ok) visible.push(opt);
            });
            if (visible.length && (sel.selectedOptions[0]?.hidden || !sel.value)) {
                sel.value = visible[0].value;
            }
        });
        if (fromSel.value && toSel.value === fromSel.value) {
            var alt = Array.from(toSel.options).find(function(o){ return !o.hidden && o.value !== fromSel.value; });
            if (alt) toSel.value = alt.value;
        }
    }
    schoolSel.addEventListener('change', syncClasses);
    syncClasses();
})();
</script>

<style>
.promo-kpi-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.promo-kpi-label{font-weight:700;letter-spacing:.04em}
.promo-kpi-value{font-size:20px;margin-top:4px;display:block}
.promo-form-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
@media(max-width:1024px){
    .promo-kpi-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
    .promo-form-grid{grid-template-columns:1fr}
}
</style>
@endsection
