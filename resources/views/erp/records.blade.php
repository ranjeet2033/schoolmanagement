@extends('erp.layout')
@section('title', $title)
@section('content')
<div class="page-heading">
    <div><div class="eyebrow">{{ $group }}</div><h1>{{ $title }}</h1><p>{{ number_format($records->total()) }} {{ Str::plural('record', $records->total()) }}</p></div>
    <div class="heading-actions">
        @if($module === 'canteen_wallets')<a class="button btn-orange" href="{{ route('suite.canteen-pos') }}">Open Canteen POS</a>@endif
        @if($module === 'rooms')<a class="button btn-cyan" href="{{ route('suite.rooms-finder') }}">Free-Room Finder</a>@endif
        <a class="button secondary" href="{{ route('erp.export', ['module'=>$module] + request()->only('q', 'school')) }}">Export CSV</a>
        @if(auth()->user()->hasPermission('records.write'))
            <a class="button primary" href="{{ route('erp.index', ['module'=>$module, 'new'=>1]) }}#record-form"><x-erp-icon name="plus"/> Add record</a>
        @endif
    </div>
</div>

@if($module === 'inventory_items' && !empty($inventorySummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL ITEMS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($inventorySummary['total_items']) }}</strong></div>
    <div class="card card-body"><small style="color:#d97706;font-weight:700">LOW STOCK ALERTS</small><strong style="font-size:20px;color:#d97706;margin-top:4px;display:block">{{ number_format($inventorySummary['low_stock']) }}</strong></div>
    <div class="card card-body"><small style="color:#dc2626;font-weight:700">OUT OF STOCK</small><strong style="font-size:20px;color:#dc2626;margin-top:4px;display:block">{{ number_format($inventorySummary['out_of_stock']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">STOCK VALUE</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">₹{{ number_format($inventorySummary['total_value'], 2) }}</strong></div>
</div>
@endif

@if(auth()->user()->hasPermission('records.write') && ($editing || request()->boolean('new')))
<section class="card record-form" id="record-form">
    <header class="card-header"><h2>{{ $editing ? 'Edit record #'.$editing->id : 'Add record' }}</h2><a class="text-link" href="{{ route('erp.index', $module) }}">Cancel</a></header>
    <form method="post" action="{{ $editing ? route('erp.update', [$module, $editing->id]) : route('erp.create', $module) }}">
        @csrf
        @if($editing) @method('put') @endif
        <div class="form-grid">
        @foreach($fields as $field => [$label, $type])
            @php
                $isNullable = is_string($type) && str_starts_with($type, '?');
                $cleanType = $isNullable ? substr($type, 1) : $type;
                $value = old($field, $editing?->$field);
                if ($cleanType === 'time' && $value) $value = substr($value, 0, 5);
            @endphp
            <label>{{ $label }}
            @if(isset($references[$field]) || is_array($cleanType))
                @php $locked = $editing && $field === 'school_id'; @endphp
                @if($locked)<input type="hidden" name="{{ $field }}" value="{{ $editing->school_id }}">@endif
                <select name="{{ $field }}" @required(!$isNullable) @disabled($locked) @if($field === 'school_id') data-school @elseif(isset($references[$field])) data-school-reference @endif>
                    <option value="">Select {{ strtolower($label) }}</option>
                    @if(isset($references[$field]))
                        @foreach($references[$field] as $id => $option)
                            <option value="{{ $id }}" data-school-id="{{ $option->school_id ?? '' }}" @selected((string) $id === (string) $value)>{{ $option->name }}{{ isset($option->admission) ? ' · '.$option->admission : '' }}</option>
                        @endforeach
                    @else
                        @foreach($cleanType as $option)<option @selected($value === $option)>{{ $option }}</option>@endforeach
                    @endif
                </select>
            @elseif($cleanType === 'textarea')
                <textarea name="{{ $field }}" rows="4" maxlength="5000" @required(!$isNullable)>{{ $value }}</textarea>
            @else
                <input name="{{ $field }}" type="{{ in_array($cleanType, ['integer','money']) ? 'number' : $cleanType }}" value="{{ $value }}" @required(!$isNullable) @if($cleanType === 'money') step=".01" min="0" @elseif($cleanType === 'integer') step="1" min="{{ $field === 'maximum' ? 1 : 0 }}" @elseif(in_array($cleanType, ['text','email'])) maxlength="255" @endif>
            @endif
            @error($field)<small class="field-error">{{ $message }}</small>@enderror
            </label>
        @endforeach
        </div>
        <button class="button primary">Save record</button>
    </form>
</section>
@endif
<section class="card">
    <form class="record-filters" action="{{ route('erp.index', $module) }}">
        <label class="hub-search"><x-erp-icon name="search"/><input type="search" name="q" value="{{ request('q') }}" placeholder="Search records" aria-label="Search records"></label>
        @if(isset($references['school_id']) && $references['school_id']->count() > 1)
            <select name="school" aria-label="Filter by school"><option value="">All schools</option>@foreach($references['school_id'] as $option)<option value="{{ $option->id }}" @selected(request()->integer('school') === $option->id)>{{ $option->name }}</option>@endforeach</select>
        @endif
        <button class="button secondary">Apply</button>
        @if($module === 'inventory_items')
            <a class="button {{ request()->boolean('low_stock') ? 'primary' : 'secondary' }}" href="{{ route('erp.index', ['module' => 'inventory_items', 'low_stock' => request()->boolean('low_stock') ? null : 1] + request()->only('q', 'school')) }}">Low Stock Only</a>
        @endif
        @if(request()->filled('q') || request()->filled('school') || request()->boolean('low_stock'))<a class="text-link" href="{{ route('erp.index', $module) }}">Clear</a>@endif
    </form>
    <div class="table-wrap"><table><thead><tr>@foreach($fields as [$label])<th scope="col">{{ $label }}</th>@endforeach<th scope="col">Actions</th></tr></thead>
    <tbody>
    @forelse($records as $record)
        <tr>
        @foreach($fields as $field => [$label, $type])
            @php
                $cleanType = is_string($type) && str_starts_with($type, '?') ? substr($type, 1) : $type;
                $value = $record->$field;
            @endphp
            <td>
            @if(isset($references[$field])) {{ ($value !== null && $value !== '') ? ($references[$field][$value]->name ?? '#'.$value) : '—' }}
            @elseif($cleanType === 'money') ₹{{ number_format($value, 2) }}
            @elseif($field === 'status') <span class="status {{ strtolower($value) }}">{{ $value }}</span>
            @elseif($cleanType === 'time') {{ substr($value, 0, 5) }}
            @elseif($cleanType === 'textarea') <details><summary>{{ Str::limit($value, 55) }}</summary><p class="notice-body">{{ $value }}</p></details>
            @elseif($module === 'inventory_items' && $field === 'quantity')
                <strong>{{ $value }}</strong>
                @if((int) $value <= 0)
                    <span class="badge rose" style="margin-left:4px">Out of Stock</span>
                @elseif((int) $value <= (int) ($record->reorder_level ?? 0))
                    <span class="badge amber" style="margin-left:4px">Low Stock</span>
                @else
                    <span class="badge green" style="margin-left:4px">In Stock</span>
                @endif
            @else {{ $value }}
            @endif
            </td>
        @endforeach
        <td><div class="row-actions">
            @if($module === 'leads' && $record->status !== 'Converted' && auth()->user()->hasPermission('records.write'))
                <form action="{{ route('suite.leads.convert', $record->id) }}" method="post">@csrf<button class="text-link" style="background:none;border:0;color:#16a34a">Convert → Student</button></form>
            @elseif($module === 'leads' && !empty($record->converted_student_id) && auth()->user()->hasPermission('module.students'))
                <a class="text-link" href="{{ route('suite.students.profile', $record->converted_student_id) }}">View Student</a>
            @elseif($module === 'payrolls')
                <a class="text-link" href="{{ route('suite.payrolls.slip', $record->id) }}">Salary Slip</a>
            @elseif($module === 'online_courses')
                <a class="text-link" href="{{ route('suite.courses.manage', $record->id) }}">Lessons</a>
            @elseif($module === 'online_exams')
                @if(auth()->user()->hasPermission('records.write'))
                    <a class="text-link" href="{{ route('suite.exams.questions', $record->id) }}">Questions</a>
                @else
                    <a class="text-link" href="{{ route('suite.exams.attempt', $record->id) }}">Attempt</a>
                @endif
            @elseif($module === 'students')
                <a class="text-link" href="{{ route('suite.students.profile', $record->id) }}">Profile</a>
                @if(auth()->user()->hasPermission('module.results'))
                    <a class="text-link" href="{{ route('suite.hpc', ['student_id' => $record->id]) }}">HPC</a>
                @endif
            @endif
            @if(auth()->user()->hasPermission('records.write'))
                @if($module === 'inventory_items')
                    <form action="{{ route('erp.inventory.adjust', $record->id) }}" method="post" style="display:inline-flex;gap:4px;align-items:center">
                        @csrf
                        <input type="number" name="delta" value="1" min="1" max="10000" style="width:54px;min-height:28px;padding:2px 6px;font-size:12px" aria-label="Quantity delta">
                        <button type="submit" name="direction" value="in" class="button secondary" style="min-height:28px;padding:2px 8px;font-size:11px">+ In</button>
                        <button type="submit" name="direction" value="out" class="button secondary" style="min-height:28px;padding:2px 8px;font-size:11px">- Out</button>
                    </form>
                @endif
                <a class="text-link" href="{{ route('erp.index', ['module'=>$module, 'edit'=>$record->id]) }}#record-form">Edit</a>
                <form action="{{ route('erp.delete', [$module, $record->id]) }}" method="post" data-delete>@csrf @method('delete')<button class="danger-link">Delete</button></form>
            @endif
        </div></td>
        </tr>
    @empty
        <tr><td colspan="{{ count($fields)+1 }}" class="empty">No records found.</td></tr>
    @endforelse
    </tbody></table></div>
    @if($records->hasPages())<div class="pagination">{{ $records->links() }}</div>@endif
</section>
@endsection
