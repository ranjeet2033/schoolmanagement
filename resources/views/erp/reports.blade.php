@extends('erp.layout')
@section('title', 'Reports')
@section('content')
<div class="page-heading"><div><div class="eyebrow">Workspace</div><h1>Reports</h1><p>Student records and fees by school.</p></div>@if(auth()->user()->hasPermission('module.fees'))<a class="button secondary" href="{{ route('erp.export', 'fees') }}">Export fees CSV</a>@endif</div>
<section class="card">
    <header class="card-header"><h2>School summary</h2></header>
    <div class="table-wrap"><table>
        <thead><tr><th scope="col">School</th><th scope="col">Student records</th><th scope="col">Fees paid</th><th scope="col">Fees pending</th><th scope="col">Attendance</th></tr></thead>
        <tbody>@forelse($schools as $school)
            @php $totals = $fees->get($school->id, collect())->pluck('total', 'status'); @endphp
            <tr><td>{{ $school->name }}</td><td>{{ $students[$school->id] ?? 0 }}</td><td>₹{{ number_format($totals->get('Paid', 0), 2) }}</td><td>₹{{ number_format($totals->get('Pending', 0), 2) }}</td><td>@if(auth()->user()->hasPermission('module.attendance'))<a class="text-link" href="{{ route('erp.index', ['module'=>'attendance','school'=>$school->id]) }}">View records</a>@else — @endif</td></tr>
        @empty<tr><td colspan="5" class="empty">No schools to report.</td></tr>@endforelse</tbody>
    </table></div>
</section>
@endsection
