@extends('erp.layout')
@section('title', '360° Reports Suite')
@section('content')
<div class="page-heading">
    <div><h1>360° Reports Suite</h1><p>Unified Fees 360, Attendance 360, Transport 360, Staff 360 &amp; Marksheet Register.</p></div>
</div>

<div class="subnav-pills">
    @foreach(['fees' => 'Fees 360', 'attendance' => 'Attendance 360', 'transport' => 'Transport 360', 'staff' => 'Staff 360', 'marksheet' => 'Marksheet Register'] as $k => $lbl)
        <a class="subnav-pill {{ $tab === $k ? 'active' : '' }}" href="{{ route('suite.reports-360', ['tab' => $k]) }}">{{ $lbl }}</a>
    @endforeach
</div>

<section class="card">
    <div class="table-wrap">
        @if($tab === 'fees')
            <table><thead><tr><th>School</th><th>Student</th><th>Fee</th><th>Due Date</th><th>Amount</th><th>Status</th></tr></thead><tbody>
                @forelse($fees as $f)
                    <tr><td>{{ $f->school_name }}</td><td>{{ $f->student_name }}</td><td>{{ $f->name }}</td><td>{{ $f->day }}</td><td>₹{{ number_format($f->amount, 2) }}</td><td><span class="status {{ strtolower($f->status) }}">{{ $f->status }}</span></td></tr>
                @empty<tr><td colspan="6" class="empty">No fee records.</td></tr>@endforelse
            </tbody></table>
        @elseif($tab === 'attendance')
            <table><thead><tr><th>Date</th><th>Student</th><th>Status</th></tr></thead><tbody>
                @forelse($attendance as $a)
                    <tr><td>{{ $a->day }}</td><td>{{ $a->student_name }}</td><td><span class="status {{ strtolower($a->status) }}">{{ $a->status }}</span></td></tr>
                @empty<tr><td colspan="3" class="empty">No attendance records.</td></tr>@endforelse
            </tbody></table>
        @elseif($tab === 'transport')
            <table><thead><tr><th>School</th><th>Route</th><th>Vehicle</th><th>Driver</th></tr></thead><tbody>
                @forelse($transport as $t)
                    <tr><td>{{ $t->school_name }}</td><td><strong>{{ $t->name }}</strong></td><td>{{ $t->vehicle }}</td><td>{{ $t->driver }}</td></tr>
                @empty<tr><td colspan="4" class="empty">No transport routes.</td></tr>@endforelse
            </tbody></table>
        @elseif($tab === 'staff')
            <table><thead><tr><th>School</th><th>Name</th><th>Email</th><th>Position</th></tr></thead><tbody>
                @forelse($staff as $s)
                    <tr><td>{{ $s->school_name }}</td><td><strong>{{ $s->name }}</strong></td><td>{{ $s->email }}</td><td><span class="badge cyan">{{ $s->position }}</span></td></tr>
                @empty<tr><td colspan="4" class="empty">No staff records.</td></tr>@endforelse
            </tbody></table>
        @else
            <table><thead><tr><th>Student</th><th>Exam</th><th>Marks</th><th>Max</th><th>%</th></tr></thead><tbody>
                @forelse($marksheet as $m)
                    <tr><td><strong>{{ $m->student_name }}</strong></td><td>{{ $m->exam_name }}</td><td><strong>{{ $m->marks }}</strong></td><td>{{ $m->maximum }}</td><td>{{ $m->maximum ? round(($m->marks/$m->maximum)*100) : 0 }}%</td></tr>
                @empty<tr><td colspan="5" class="empty">No marksheet records.</td></tr>@endforelse
            </tbody></table>
        @endif
    </div>
</section>
@endsection
