@extends('erp.layout')
@section('title', $title)
@section('content')
<div class="page-heading">
    <div><div class="eyebrow">{{ $group }}</div><h1>{{ $title }}</h1><p>{{ number_format($records->total()) }} {{ Str::plural('record', $records->total()) }}</p></div>
    <div class="heading-actions">
        @if($module === 'canteen_wallets')<a class="button btn-orange" href="{{ route('suite.canteen-pos') }}">Open Canteen POS</a>@endif
        @if($module === 'rooms')
            <a class="button btn-cyan" href="{{ route('suite.rooms-finder') }}">Free-Room Finder</a>
            <a class="button secondary" href="{{ route('suite.room-bookings') }}">Room Bookings</a>
        @endif
        @if($module === 'late_fine_rules' && auth()->user()->hasPermission('module.fees'))
            <a class="button secondary" href="{{ route('suite.fees.workspace') }}">Finance &amp; Fees</a>
            <a class="button secondary" href="{{ route('suite.fees.workspace', ['tab' => 'due']) }}">Overdue Fees</a>
        @endif
        @if($module === 'classes' && \App\Support\ImportUndoAuth::canAccessImportHub(auth()->user()))<a class="button secondary" href="{{ route('suite.import-hub') }}">Import CSV</a>@endif
        @if($module === 'classes' && auth()->user()->hasPermission('module.students') && auth()->user()->hasPermission('records.write'))<a class="button secondary" href="{{ route('suite.promotions') }}">Promotions</a>@endif
        @if($module === 'students')
            <a class="button secondary" href="{{ route('suite.id-cards') }}">ID Cards</a>
            @if(auth()->user()->hasPermission('records.write'))<a class="button secondary" href="{{ route('suite.promotions') }}">Promotions</a>@endif
            @if(\App\Support\ImportUndoAuth::canAccessImportHub(auth()->user()))<a class="button secondary" href="{{ route('suite.import-hub') }}">Import CSV</a>@endif
            @if(\App\Support\ImportUndoAuth::canRestoreStudents(auth()->user()))<a class="button secondary" href="{{ route('suite.undo-center') }}">Recycle Bin</a>@endif
        @endif
        @if($module === 'staff')
            @if(\App\Support\ImportUndoAuth::canAccessImportHub(auth()->user()))<a class="button secondary" href="{{ route('suite.import-hub') }}">Import CSV</a>@endif
            @if(auth()->user()->hasPermission('module.payrolls'))<a class="button secondary" href="{{ route('erp.index', 'payrolls') }}">Payroll</a>@endif
        @endif
        @if($module === 'timetable' && auth()->user()->hasPermission('module.live_classes'))
            <a class="button secondary" href="{{ route('erp.index', 'live_classes') }}">Live Classes</a>
        @endif
        @if($module === 'attendance')
            <a class="button secondary" href="{{ route('suite.smart-attendance') }}">QR &amp; Biometric</a>
            @if(auth()->user()->hasPermission('reports.attendance-trends'))<a class="button secondary" href="{{ route('platform.reports.attendance-trends') }}">Attendance Trends</a>@endif
        @endif
        @if($module === 'exams')
            @if(auth()->user()->hasPermission('module.results'))<a class="button secondary" href="{{ route('erp.index', 'results') }}">Results</a>@endif
            @if(auth()->user()->hasPermission('module.online_exams'))<a class="button secondary" href="{{ route('erp.index', 'online_exams') }}">Online Exams (CBT)</a>@endif
        @endif
        @if($module === 'results')
            @if(auth()->user()->hasPermission('module.exams'))<a class="button secondary" href="{{ route('erp.index', 'exams') }}">Exams</a>@endif
            <a class="button secondary" href="{{ route('suite.hpc') }}">HPC</a>
            <a class="button secondary" href="{{ route('suite.certificates') }}">Certificates</a>
        @endif
        @if($module === 'homework')
            @if(auth()->user()->hasPermission('module.lesson_plans'))<a class="button secondary" href="{{ route('erp.index', 'lesson_plans') }}">Lesson Planner</a>@endif
            @if(auth()->user()->hasPermission('module.study_materials'))<a class="button secondary" href="{{ route('erp.index', 'study_materials') }}">Study Center</a>@endif
        @endif
        @if($module === 'lesson_plans')
            @if(auth()->user()->hasPermission('module.homework'))<a class="button secondary" href="{{ route('erp.index', 'homework') }}">Homework</a>@endif
            @if(auth()->user()->hasPermission('module.study_materials'))<a class="button secondary" href="{{ route('erp.index', 'study_materials') }}">Study Center</a>@endif
        @endif
        @if($module === 'study_materials')
            @if(auth()->user()->hasPermission('module.homework'))<a class="button secondary" href="{{ route('erp.index', 'homework') }}">Homework</a>@endif
            @if(auth()->user()->hasPermission('module.online_courses'))<a class="button secondary" href="{{ route('erp.index', 'online_courses') }}">Online Courses</a>@endif
        @endif
        @if($module === 'health_records' && auth()->user()->hasPermission('module.students'))
            <a class="button secondary" href="{{ route('erp.index', 'students') }}">Students</a>
        @endif
        @if($module === 'ptm_meetings')
            @if(auth()->user()->hasPermission('module.students'))<a class="button secondary" href="{{ route('erp.index', 'students') }}">Students</a>@endif
            @if(auth()->user()->hasPermission('module.chat_messages'))<a class="button secondary" href="{{ route('erp.index', 'chat_messages') }}">Student-Teacher Chat</a>@endif
        @endif
        @if($module === 'chat_messages' && auth()->user()->hasPermission('module.ptm_meetings'))
            <a class="button secondary" href="{{ route('erp.index', 'ptm_meetings') }}">PTM Meetings</a>
        @endif
        @if($module === 'online_exams')
            @if(auth()->user()->hasPermission('module.exams'))<a class="button secondary" href="{{ route('erp.index', 'exams') }}">Exams</a>@endif
            @if(auth()->user()->hasPermission('module.results'))<a class="button secondary" href="{{ route('erp.index', 'results') }}">Results</a>@endif
        @endif
        @if($module === 'competencies' && auth()->user()->hasPermission('module.results'))
            <a class="button secondary" href="{{ route('suite.hpc') }}">HPC</a>
            <a class="button secondary" href="{{ route('erp.index', 'results') }}">Results</a>
        @endif
        @if($module === 'osm_evaluations')
            @if(auth()->user()->hasPermission('module.exams'))<a class="button secondary" href="{{ route('erp.index', 'exams') }}">Exams</a>@endif
            @if(auth()->user()->hasPermission('module.results'))<a class="button secondary" href="{{ route('erp.index', 'results') }}">Results</a>@endif
        @endif
        @if($module === 'online_courses' && auth()->user()->hasPermission('module.study_materials'))
            <a class="button secondary" href="{{ route('erp.index', 'study_materials') }}">Study Center</a>
        @endif
        @if($module === 'live_classes')
            @if(auth()->user()->hasPermission('module.timetable'))<a class="button secondary" href="{{ route('erp.index', 'timetable') }}">Timetable</a>@endif
            @if(auth()->user()->hasPermission('module.online_courses'))<a class="button secondary" href="{{ route('erp.index', 'online_courses') }}">Online Courses</a>@endif
        @endif
        @if($module === 'fees')
            <a class="button secondary" href="{{ route('suite.fees.workspace') }}">Finance &amp; Fees Hub</a>
        @endif
        @if($module === 'library')
            <a class="button secondary" href="{{ route('suite.library-issues') }}">Library Circulation</a>
        @endif
        @if($module === 'transport')
            <a class="button secondary" href="{{ route('suite.transport-boarding') }}">Boarding Log</a>
        @endif
        @if($module === 'notices')
            <a class="button secondary" href="{{ route('dashboard') }}">Dashboard</a>
        @endif
        @if($module === 'leads' && auth()->user()->hasPermission('module.students'))
            <a class="button secondary" href="{{ route('erp.index', 'students') }}">Students</a>
        @endif
        @if($module === 'surveys' && auth()->user()->hasPermission('reports.view'))
            <a class="button secondary" href="{{ route('suite.reports-360') }}">Reports 360</a>
        @endif
        @if($module === 'accounts_ledger')
            @if(auth()->user()->hasPermission('reports.income-expense'))<a class="button secondary" href="{{ route('platform.reports.income-expense') }}">Income &amp; Expense Report</a>@endif
            @if(auth()->user()->hasPermission('module.fees'))<a class="button secondary" href="{{ route('suite.fees.workspace') }}">Finance &amp; Fees Hub</a>@endif
        @endif
        @if($module === 'payrolls')
            @if(auth()->user()->hasPermission('module.staff'))<a class="button secondary" href="{{ route('erp.index', 'staff') }}">Staff</a>@endif
            @if(auth()->user()->hasPermission('module.accounts_ledger'))<a class="button secondary" href="{{ route('erp.index', 'accounts_ledger') }}">Accounts &amp; Finance</a>@endif
        @endif
        @if($module === 'hostels')
            <a class="button secondary" href="{{ route('suite.hostel-allocations') }}">Hostel Allocations</a>
        @endif
        @if($module === 'inventory_items' && auth()->user()->hasPermission('module.assets'))
            <a class="button secondary" href="{{ route('erp.index', 'assets') }}">Assets</a>
        @endif
        @if($module === 'assets' && auth()->user()->hasPermission('module.inventory_items'))
            <a class="button secondary" href="{{ route('erp.index', 'inventory_items') }}">Inventory</a>
        @endif
        @if($module === 'front_office' && auth()->user()->hasPermission('module.leads'))
            <a class="button secondary" href="{{ route('erp.index', 'leads') }}">Leads</a>
        @endif
        @if($module === 'labs')
            <a class="button secondary" href="{{ route('suite.lab-desk') }}">Lab Desk</a>
        @endif
        @if($module === 'alumni')
            <a class="button secondary" href="{{ route('suite.reunions') }}">Reunions &amp; RSVPs</a>
        @endif
        @if($module === 'school_pages' && auth()->user()->hasPermission('module.notices'))
            <a class="button secondary" href="{{ route('erp.index', 'notices') }}">Notices</a>
        @endif
        @if($module === 'biometric_devices' && auth()->user()->hasPermission('module.attendance'))
            <a class="button secondary" href="{{ route('suite.smart-attendance') }}">QR &amp; Biometric</a>
        @endif
        @if($module === 'cctv_cameras' && auth()->user()->hasPermission('module.biometric_devices'))
            <a class="button secondary" href="{{ route('erp.index', 'biometric_devices') }}">Biometric Devices</a>
        @endif
        @if($module === 'kb_articles')
            <a class="button secondary" href="{{ route('suite.ai-assistant') }}">AI Helpdesk</a>
        @endif
        <a class="button secondary" href="{{ route('erp.export', ['module'=>$module] + request()->only('q', 'school', 'class_id', 'status', 'position', 'day', 'staff_id', 'time_filter', 'exam_id', 'material_type', 'blood_group', 'has_allergies', 'meeting_date', 'participant', 'question_type', 'level', 'platform', 'availability', 'source', 'audience', 'entry_type', 'payment_mode', 'from', 'to', 'pay_month', 'room_type', 'category', 'visit_date', 'lab_type', 'rsvp_status', 'graduation_year', 'section_type', 'device_type', 'parent_consent', 'low_stock', 'overdue')) }}">Export CSV</a>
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

@if($module === 'late_fine_rules' && !empty($lateFineSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL RULES</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($lateFineSummary['total_rules']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">ACTIVE RULES</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($lateFineSummary['active_rules']) }}</strong></div>
    <div class="card card-body"><small style="color:#d97706;font-weight:700">OVERDUE FEE ITEMS</small><strong style="font-size:20px;color:#d97706;margin-top:4px;display:block">{{ number_format($lateFineSummary['overdue_fees']) }}</strong></div>
    <div class="card card-body"><small style="color:#dc2626;font-weight:700">OVERDUE AMOUNT</small><strong style="font-size:20px;color:#dc2626;margin-top:4px;display:block">₹{{ number_format($lateFineSummary['overdue_amount'], 2) }}</strong></div>
</div>
@endif

@if($module === 'classes' && !empty($classSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL CLASSES</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($classSummary['total_classes']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">ACTIVE STUDENTS</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($classSummary['total_students']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">ACADEMIC YEARS</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($classSummary['academic_years']) }}</strong></div>
    <div class="card card-body"><small style="color:#d97706;font-weight:700">EMPTY CLASSES</small><strong style="font-size:20px;color:#d97706;margin-top:4px;display:block">{{ number_format($classSummary['empty_classes']) }}</strong></div>
</div>
@endif

@if($module === 'students' && !empty($studentSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL STUDENTS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($studentSummary['total']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">ENROLLED</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($studentSummary['enrolled']) }}</strong></div>
    <div class="card card-body"><small style="color:#d97706;font-weight:700">INACTIVE / OTHER</small><strong style="font-size:20px;color:#d97706;margin-top:4px;display:block">{{ number_format($studentSummary['inactive']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">ACTIVE CLASSES</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($studentSummary['classes']) }}</strong></div>
</div>
@endif

@if($module === 'staff' && !empty($staffSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL STAFF</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($staffSummary['total']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">TEACHERS</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($staffSummary['teachers']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">ADMIN &amp; ACCOUNTS</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($staffSummary['admin_acc']) }}</strong></div>
    <div class="card card-body"><small style="color:#d97706;font-weight:700">SUPPORT</small><strong style="font-size:20px;color:#d97706;margin-top:4px;display:block">{{ number_format($staffSummary['support']) }}</strong></div>
</div>
@endif

@if($module === 'timetable' && !empty($timetableSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL PERIODS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($timetableSummary['total_periods']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">CLASSES COVERED</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($timetableSummary['classes_covered']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">TEACHERS ASSIGNED</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($timetableSummary['teachers_assigned']) }}</strong></div>
    <div class="card card-body"><small style="color:#d97706;font-weight:700">ACTIVE DAYS</small><strong style="font-size:20px;color:#d97706;margin-top:4px;display:block">{{ number_format($timetableSummary['active_days']) }}</strong></div>
</div>
@endif

@if($module === 'attendance' && !empty($attendanceSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL RECORDS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($attendanceSummary['total']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">PRESENT</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($attendanceSummary['present']) }}</strong></div>
    <div class="card card-body"><small style="color:#dc2626;font-weight:700">ABSENT</small><strong style="font-size:20px;color:#dc2626;margin-top:4px;display:block">{{ number_format($attendanceSummary['absent']) }}</strong></div>
    <div class="card card-body"><small style="color:#d97706;font-weight:700">LATE / EXCUSED</small><strong style="font-size:20px;color:#d97706;margin-top:4px;display:block">{{ number_format($attendanceSummary['late_excused']) }}</strong></div>
</div>
@endif

@if($module === 'exams' && !empty($examSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL EXAMS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($examSummary['total_exams']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">UPCOMING EXAMS</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($examSummary['upcoming']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">COMPLETED / PAST</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($examSummary['past']) }}</strong></div>
    <div class="card card-body"><small style="color:#d97706;font-weight:700">RESULTS RECORDED</small><strong style="font-size:20px;color:#d97706;margin-top:4px;display:block">{{ number_format($examSummary['results_recorded']) }}</strong></div>
</div>
@endif

@if($module === 'results' && !empty($resultSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL RESULTS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($resultSummary['total_results']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">EXAMS GRADED</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($resultSummary['exams_graded']) }}</strong></div>
    <div class="card card-body"><small style="color:#0891b2;font-weight:700">AVERAGE SCORE</small><strong style="font-size:20px;color:#0891b2;margin-top:4px;display:block">{{ number_format($resultSummary['avg_pct'], 1) }}%</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">PASS RATE (≥35%)</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($resultSummary['pass_rate'], 1) }}%</strong></div>
</div>
@endif

@if($module === 'homework' && !empty($homeworkSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL HOMEWORK</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($homeworkSummary['total']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">ASSIGNED</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($homeworkSummary['assigned']) }}</strong></div>
    <a class="card card-body" href="{{ route('erp.index', ['module' => 'homework', 'overdue' => 1]) }}" style="text-decoration:none"><small style="color:#dc2626;font-weight:700">OVERDUE</small><strong style="font-size:20px;color:#dc2626;margin-top:4px;display:block">{{ number_format($homeworkSummary['overdue']) }}</strong></a>
    <div class="card card-body"><small style="color:#059669;font-weight:700">GRADED</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($homeworkSummary['graded']) }}</strong></div>
</div>
@endif

@if($module === 'lesson_plans' && !empty($lessonPlanSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL PLANS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($lessonPlanSummary['total']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">PLANNED</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($lessonPlanSummary['planned']) }}</strong></div>
    <div class="card card-body"><small style="color:#d97706;font-weight:700">IN PROGRESS</small><strong style="font-size:20px;color:#d97706;margin-top:4px;display:block">{{ number_format($lessonPlanSummary['in_progress']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">COMPLETED</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($lessonPlanSummary['completed']) }}</strong></div>
</div>
@endif

@if($module === 'study_materials' && !empty($studySummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL MATERIALS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($studySummary['total']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">PDF NOTES</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($studySummary['pdf_notes']) }}</strong></div>
    <div class="card card-body"><small style="color:#0891b2;font-weight:700">VIDEO LINKS</small><strong style="font-size:20px;color:#0891b2;margin-top:4px;display:block">{{ number_format($studySummary['video_links']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">SYLLABUS &amp; Q-BANK</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($studySummary['syllabus_qb']) }}</strong></div>
</div>
@endif

@if($module === 'health_records' && !empty($healthSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL RECORDS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($healthSummary['total']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">STUDENTS COVERED</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($healthSummary['students_covered']) }}</strong></div>
    <div class="card card-body"><small style="color:#dc2626;font-weight:700">ALLERGY ALERTS</small><strong style="font-size:20px;color:#dc2626;margin-top:4px;display:block">{{ number_format($healthSummary['with_allergies']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">RECENT CHECKUPS (30D)</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($healthSummary['recent_checkups']) }}</strong></div>
</div>
@endif

@if($module === 'ptm_meetings' && !empty($ptmSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL MEETINGS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($ptmSummary['total']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">SCHEDULED</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($ptmSummary['scheduled']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">COMPLETED</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($ptmSummary['completed']) }}</strong></div>
    <div class="card card-body"><small style="color:#dc2626;font-weight:700">CANCELLED</small><strong style="font-size:20px;color:#dc2626;margin-top:4px;display:block">{{ number_format($ptmSummary['cancelled']) }}</strong></div>
</div>
@endif

@if($module === 'chat_messages' && !empty($chatSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL MESSAGES</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($chatSummary['total']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">SENDERS</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($chatSummary['senders']) }}</strong></div>
    <div class="card card-body"><small style="color:#0891b2;font-weight:700">RECIPIENTS</small><strong style="font-size:20px;color:#0891b2;margin-top:4px;display:block">{{ number_format($chatSummary['recipients']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">SENT TODAY</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($chatSummary['today']) }}</strong></div>
</div>
@endif

@if($module === 'online_exams' && !empty($cbtSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL CBT EXAMS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($cbtSummary['total']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">PUBLISHED</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($cbtSummary['published']) }}</strong></div>
    <div class="card card-body"><small style="color:#d97706;font-weight:700">DRAFT</small><strong style="font-size:20px;color:#d97706;margin-top:4px;display:block">{{ number_format($cbtSummary['draft']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">ATTEMPTS</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($cbtSummary['attempts']) }}</strong></div>
</div>
@endif

@if($module === 'competencies' && !empty($competencySummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL ASSESSMENTS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($competencySummary['total']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">STUDENTS ASSESSED</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($competencySummary['students_assessed']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">PROFICIENT / EXEMPLARY</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($competencySummary['proficient_exemplary']) }}</strong></div>
    <div class="card card-body"><small style="color:#0891b2;font-weight:700">DOMAINS</small><strong style="font-size:20px;color:#0891b2;margin-top:4px;display:block">{{ number_format($competencySummary['domains']) }}</strong></div>
</div>
@endif

@if($module === 'osm_evaluations' && !empty($osmSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL SHEETS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($osmSummary['total']) }}</strong></div>
    <div class="card card-body"><small style="color:#d97706;font-weight:700">PENDING</small><strong style="font-size:20px;color:#d97706;margin-top:4px;display:block">{{ number_format($osmSummary['pending']) }}</strong></div>
    <div class="card card-body"><small style="color:#0891b2;font-weight:700">CHECKED</small><strong style="font-size:20px;color:#0891b2;margin-top:4px;display:block">{{ number_format($osmSummary['checked']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">MODERATED</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($osmSummary['moderated']) }}</strong></div>
</div>
@endif

@if($module === 'online_courses' && !empty($lmsSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL COURSES</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($lmsSummary['total']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">PUBLISHED</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($lmsSummary['published']) }}</strong></div>
    <div class="card card-body"><small style="color:#d97706;font-weight:700">DRAFT</small><strong style="font-size:20px;color:#d97706;margin-top:4px;display:block">{{ number_format($lmsSummary['draft']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">ENROLLMENTS</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($lmsSummary['enrollments']) }}</strong></div>
</div>
@endif

@if($module === 'live_classes' && !empty($liveClassSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL SESSIONS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($liveClassSummary['total']) }}</strong></div>
    <div class="card card-body"><small style="color:#dc2626;font-weight:700">LIVE NOW</small><strong style="font-size:20px;color:#dc2626;margin-top:4px;display:block">{{ number_format($liveClassSummary['live']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">SCHEDULED</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($liveClassSummary['scheduled']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">COMPLETED</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($liveClassSummary['completed']) }}</strong></div>
</div>
@endif

@if($module === 'fees' && !empty($feesSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL FEE ITEMS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($feesSummary['total_items']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">COLLECTED</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">₹{{ number_format($feesSummary['collected'], 2) }}</strong></div>
    <div class="card card-body"><small style="color:#dc2626;font-weight:700">PENDING DUE</small><strong style="font-size:20px;color:#dc2626;margin-top:4px;display:block">₹{{ number_format($feesSummary['pending'], 2) }}</strong></div>
    <div class="card card-body"><small style="color:#64748b;font-weight:700">WAIVED ITEMS</small><strong style="font-size:20px;color:#64748b;margin-top:4px;display:block">{{ number_format($feesSummary['waived']) }}</strong></div>
</div>
@endif

@if($module === 'library' && !empty($librarySummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL TITLES</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($librarySummary['total_titles']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">TOTAL COPIES</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($librarySummary['total_copies']) }}</strong></div>
    <div class="card card-body"><small style="color:#d97706;font-weight:700">ISSUED OUT</small><strong style="font-size:20px;color:#d97706;margin-top:4px;display:block">{{ number_format($librarySummary['issued_out']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">AVAILABLE COPIES</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($librarySummary['available_copies']) }}</strong></div>
</div>
@endif

@if($module === 'transport' && !empty($transportSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL ROUTES</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($transportSummary['total_routes']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">VEHICLES</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($transportSummary['vehicles']) }}</strong></div>
    <div class="card card-body"><small style="color:#0891b2;font-weight:700">DRIVERS</small><strong style="font-size:20px;color:#0891b2;margin-top:4px;display:block">{{ number_format($transportSummary['drivers']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">TODAY BOARDINGS</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($transportSummary['today_boardings']) }}</strong></div>
</div>
@endif

@if($module === 'notices' && !empty($noticeSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL NOTICES</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($noticeSummary['total']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">PUBLISHED</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($noticeSummary['published']) }}</strong></div>
    <div class="card card-body"><small style="color:#d97706;font-weight:700">SCHEDULED</small><strong style="font-size:20px;color:#d97706;margin-top:4px;display:block">{{ number_format($noticeSummary['scheduled']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">THIS MONTH</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($noticeSummary['this_month']) }}</strong></div>
</div>
@endif

@if($module === 'leads' && !empty($leadSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL LEADS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($leadSummary['total']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">NEW</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($leadSummary['new']) }}</strong></div>
    <div class="card card-body"><small style="color:#d97706;font-weight:700">CONTACTED / VISITED</small><strong style="font-size:20px;color:#d97706;margin-top:4px;display:block">{{ number_format($leadSummary['in_progress']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">CONVERTED</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($leadSummary['converted']) }}</strong></div>
</div>
@endif

@if($module === 'surveys' && !empty($surveySummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL SURVEYS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($surveySummary['total']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">ACTIVE SURVEYS</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($surveySummary['active']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">TOTAL RESPONSES</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($surveySummary['responses']) }}</strong></div>
    <div class="card card-body"><small style="color:#d97706;font-weight:700">AVG NPS SCORE</small><strong style="font-size:20px;color:#d97706;margin-top:4px;display:block">{{ $surveySummary['avg_nps'] }} / 100</strong></div>
</div>
@endif

@if($module === 'accounts_ledger' && !empty($ledgerSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL ENTRIES</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($ledgerSummary['total_entries']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">TOTAL INCOME</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">₹{{ number_format($ledgerSummary['income'], 2) }}</strong></div>
    <div class="card card-body"><small style="color:#dc2626;font-weight:700">TOTAL EXPENSE</small><strong style="font-size:20px;color:#dc2626;margin-top:4px;display:block">₹{{ number_format($ledgerSummary['expense'], 2) }}</strong></div>
    <div class="card card-body"><small style="color:{{ $ledgerSummary['net'] >= 0 ? '#059669' : '#dc2626' }};font-weight:700">NET BALANCE</small><strong style="font-size:20px;color:{{ $ledgerSummary['net'] >= 0 ? '#059669' : '#dc2626' }};margin-top:4px;display:block">₹{{ number_format($ledgerSummary['net'], 2) }}</strong></div>
</div>
@endif

@if($module === 'payrolls' && !empty($payrollSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL PAYROLLS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($payrollSummary['total']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">PAID ENTRIES</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($payrollSummary['paid_count']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">PAID DISBURSAL</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">₹{{ number_format($payrollSummary['paid_amount'], 2) }}</strong></div>
    <div class="card card-body"><small style="color:#d97706;font-weight:700">PENDING PAYOUT</small><strong style="font-size:20px;color:#d97706;margin-top:4px;display:block">₹{{ number_format($payrollSummary['pending_amount'], 2) }}</strong></div>
</div>
@endif

@if($module === 'hostels' && !empty($hostelSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL ROOMS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($hostelSummary['total_rooms']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">TOTAL BEDS</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($hostelSummary['total_beds']) }}</strong></div>
    <div class="card card-body"><small style="color:#d97706;font-weight:700">OCCUPIED BEDS</small><strong style="font-size:20px;color:#d97706;margin-top:4px;display:block">{{ number_format($hostelSummary['occupied_beds']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">AVAILABLE BEDS</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($hostelSummary['available_beds']) }}</strong></div>
</div>
@endif

@if($module === 'assets' && !empty($assetSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL ASSETS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($assetSummary['total']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">IN USE</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($assetSummary['in_use']) }}</strong></div>
    <div class="card card-body"><small style="color:#d97706;font-weight:700">MAINTENANCE</small><strong style="font-size:20px;color:#d97706;margin-top:4px;display:block">{{ number_format($assetSummary['maintenance']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">ASSET VALUE</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">₹{{ number_format($assetSummary['total_value'], 2) }}</strong></div>
</div>
@endif

@if($module === 'front_office' && !empty($frontOfficeSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL ENTRIES</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($frontOfficeSummary['total']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">TODAY'S ENTRIES</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($frontOfficeSummary['today']) }}</strong></div>
    <div class="card card-body"><small style="color:#d97706;font-weight:700">PENDING</small><strong style="font-size:20px;color:#d97706;margin-top:4px;display:block">{{ number_format($frontOfficeSummary['pending']) }}</strong></div>
    <div class="card card-body"><small style="color:#0891b2;font-weight:700">VISITORS</small><strong style="font-size:20px;color:#0891b2;margin-top:4px;display:block">{{ number_format($frontOfficeSummary['visitors']) }}</strong></div>
</div>
@endif

@if($module === 'canteen_wallets' && !empty($canteenSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL WALLETS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($canteenSummary['total']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">ACTIVE WALLETS</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($canteenSummary['active']) }}</strong></div>
    <div class="card card-body"><small style="color:#dc2626;font-weight:700">FROZEN WALLETS</small><strong style="font-size:20px;color:#dc2626;margin-top:4px;display:block">{{ number_format($canteenSummary['frozen']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">TOTAL BALANCE</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">₹{{ number_format($canteenSummary['total_balance'], 2) }}</strong></div>
</div>
@endif

@if($module === 'labs' && !empty($labSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL LABS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($labSummary['total_labs']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">OPERATIONAL</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($labSummary['operational']) }}</strong></div>
    <div class="card card-body"><small style="color:#d97706;font-weight:700">MAINTENANCE</small><strong style="font-size:20px;color:#d97706;margin-top:4px;display:block">{{ number_format($labSummary['maintenance']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">BENCHES / PCS</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($labSummary['total_benches']) }}</strong></div>
</div>
@endif

@if($module === 'rooms' && !empty($roomSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL ROOMS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($roomSummary['total_rooms']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">AVAILABLE</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($roomSummary['available']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">TOTAL CAPACITY</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($roomSummary['total_capacity']) }}</strong></div>
    <div class="card card-body"><small style="color:#0891b2;font-weight:700">ACTIVE BOOKINGS</small><strong style="font-size:20px;color:#0891b2;margin-top:4px;display:block">{{ number_format($roomSummary['active_bookings']) }}</strong></div>
</div>
@endif

@if($module === 'alumni' && !empty($alumniSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL ALUMNI</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($alumniSummary['total']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">ATTENDING</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($alumniSummary['attending']) }}</strong></div>
    <div class="card card-body"><small style="color:#d97706;font-weight:700">WAITLIST</small><strong style="font-size:20px;color:#d97706;margin-top:4px;display:block">{{ number_format($alumniSummary['waitlist']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">PASS-OUT BATCHES</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($alumniSummary['batches']) }}</strong></div>
</div>
@endif

@if($module === 'school_pages' && !empty($schoolPageSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL PAGES</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($schoolPageSummary['total']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">PUBLISHED</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($schoolPageSummary['published']) }}</strong></div>
    <div class="card card-body"><small style="color:#d97706;font-weight:700">DRAFTS</small><strong style="font-size:20px;color:#d97706;margin-top:4px;display:block">{{ number_format($schoolPageSummary['draft']) }}</strong></div>
    <div class="card card-body"><small style="color:#0891b2;font-weight:700">COMPLIANCE</small><strong style="font-size:20px;color:#0891b2;margin-top:4px;display:block">{{ number_format($schoolPageSummary['compliance']) }}</strong></div>
</div>
@endif

@if($module === 'biometric_devices' && !empty($biometricSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL DEVICES</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($biometricSummary['total']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">ONLINE</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($biometricSummary['online']) }}</strong></div>
    <div class="card card-body"><small style="color:#dc2626;font-weight:700">OFFLINE</small><strong style="font-size:20px;color:#dc2626;margin-top:4px;display:block">{{ number_format($biometricSummary['offline']) }}</strong></div>
    <div class="card card-body"><small style="color:#0891b2;font-weight:700">QR SCANNERS</small><strong style="font-size:20px;color:#0891b2;margin-top:4px;display:block">{{ number_format($biometricSummary['qr_scanners']) }}</strong></div>
</div>
@endif

@if($module === 'cctv_cameras' && !empty($cctvSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL CAMERAS</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($cctvSummary['total']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">ACTIVE</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($cctvSummary['active']) }}</strong></div>
    <div class="card card-body"><small style="color:#dc2626;font-weight:700">INACTIVE</small><strong style="font-size:20px;color:#dc2626;margin-top:4px;display:block">{{ number_format($cctvSummary['inactive']) }}</strong></div>
    <div class="card card-body"><small style="color:#0891b2;font-weight:700">PARENT ACCESS</small><strong style="font-size:20px;color:#0891b2;margin-top:4px;display:block">{{ number_format($cctvSummary['parent_enabled']) }}</strong></div>
</div>
@endif

@if($module === 'kb_articles' && !empty($kbSummary))
<div class="insights-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:16px">
    <div class="card card-body"><small style="color:var(--muted);font-weight:700">TOTAL ARTICLES</small><strong style="font-size:20px;margin-top:4px;display:block">{{ number_format($kbSummary['total']) }}</strong></div>
    <div class="card card-body"><small style="color:#059669;font-weight:700">PUBLISHED</small><strong style="font-size:20px;color:#059669;margin-top:4px;display:block">{{ number_format($kbSummary['published']) }}</strong></div>
    <div class="card card-body"><small style="color:#d97706;font-weight:700">DRAFTS</small><strong style="font-size:20px;color:#d97706;margin-top:4px;display:block">{{ number_format($kbSummary['draft']) }}</strong></div>
    <div class="card card-body"><small style="color:#4f46e5;font-weight:700">GLOBAL FAQS</small><strong style="font-size:20px;color:#4f46e5;margin-top:4px;display:block">{{ number_format($kbSummary['global']) }}</strong></div>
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
                $default = $editing?->$field;
                if (!$editing && $field === 'school_id') {
                    $default = \App\Support\SchoolContext::resolve();
                }
                $value = old($field, $default);
                if (!$editing && $module === 'chat_messages' && ($value === null || $value === '')) {
                    if ($field === 'sender_name') $value = auth()->user()?->name;
                    elseif ($field === 'recipient_name' && request()->filled('reply_to')) $value = request('reply_to');
                    elseif ($field === 'name' && request()->filled('subject')) $value = request('subject');
                }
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
        @if(in_array($module, ['students', 'timetable', 'exams', 'homework', 'lesson_plans', 'study_materials', 'online_exams', 'online_courses', 'live_classes'], true) && isset($references['class_id']) && $references['class_id']->count() > 0)
            <select name="class_id" aria-label="Filter by class"><option value="">All classes</option>@foreach($references['class_id'] as $option)<option value="{{ $option->id }}" @selected(request()->integer('class_id') === (int) $option->id)>{{ $option->name }}</option>@endforeach</select>
        @endif
        @if($module === 'live_classes')
            @if(isset($references['staff_id']) && $references['staff_id']->count() > 0)
                <select name="staff_id" aria-label="Filter by teacher"><option value="">All teachers</option>@foreach($references['staff_id'] as $option)<option value="{{ $option->id }}" @selected(request()->integer('staff_id') === (int) $option->id)>{{ $option->name }}</option>@endforeach</select>
            @endif
            <select name="platform" aria-label="Filter by platform">
                <option value="">All platforms</option>
                @foreach(['Google Meet', 'Zoom', 'Jitsi', 'MS Teams'] as $plOpt)<option value="{{ $plOpt }}" @selected(request('platform') === $plOpt)>{{ $plOpt }}</option>@endforeach
            </select>
            <select name="status" aria-label="Filter by live class status">
                <option value="">All statuses</option>
                @foreach(['Scheduled', 'Live', 'Completed'] as $lcOpt)<option value="{{ $lcOpt }}" @selected(request('status') === $lcOpt)>{{ $lcOpt }}</option>@endforeach
            </select>
        @endif
        @if($module === 'online_courses')
            <select name="status" aria-label="Filter by course status">
                <option value="">All statuses</option>
                @foreach(['Draft', 'Published', 'Archived'] as $lmsOpt)<option value="{{ $lmsOpt }}" @selected(request('status') === $lmsOpt)>{{ $lmsOpt }}</option>@endforeach
            </select>
        @endif
        @if($module === 'online_exams')
            <select name="question_type" aria-label="Filter by question type">
                <option value="">All types</option>
                @foreach(['MCQ', 'True/False', 'Short Answer', 'Mixed'] as $qtOpt)<option value="{{ $qtOpt }}" @selected(request('question_type') === $qtOpt)>{{ $qtOpt }}</option>@endforeach
            </select>
            <select name="status" aria-label="Filter by CBT status">
                <option value="">All statuses</option>
                @foreach(['Draft', 'Published', 'Closed'] as $cbtOpt)<option value="{{ $cbtOpt }}" @selected(request('status') === $cbtOpt)>{{ $cbtOpt }}</option>@endforeach
            </select>
        @endif
        @if($module === 'study_materials')
            <select name="material_type" aria-label="Filter by material type">
                <option value="">All types</option>
                @foreach(['PDF Notes', 'Video Link', 'Syllabus', 'Question Bank'] as $mtOpt)<option value="{{ $mtOpt }}" @selected(request('material_type') === $mtOpt)>{{ $mtOpt }}</option>@endforeach
            </select>
        @endif
        @if($module === 'lesson_plans')
            @if(isset($references['staff_id']) && $references['staff_id']->count() > 0)
                <select name="staff_id" aria-label="Filter by teacher"><option value="">All teachers</option>@foreach($references['staff_id'] as $option)<option value="{{ $option->id }}" @selected(request()->integer('staff_id') === (int) $option->id)>{{ $option->name }}</option>@endforeach</select>
            @endif
            <select name="status" aria-label="Filter by lesson plan status">
                <option value="">All statuses</option>
                @foreach(['Planned', 'In Progress', 'Completed'] as $lpOpt)<option value="{{ $lpOpt }}" @selected(request('status') === $lpOpt)>{{ $lpOpt }}</option>@endforeach
            </select>
        @endif
        @if($module === 'homework')
            <select name="status" aria-label="Filter by homework status">
                <option value="">All statuses</option>
                @foreach(['Assigned', 'Submitted', 'Graded'] as $hwOpt)<option value="{{ $hwOpt }}" @selected(request('status') === $hwOpt)>{{ $hwOpt }}</option>@endforeach
            </select>
            <select name="overdue" aria-label="Filter by due state">
                <option value="">All due dates</option>
                <option value="1" @selected(request()->boolean('overdue'))>Overdue only</option>
            </select>
        @endif
        @if($module === 'exams')
            <select name="time_filter" aria-label="Filter by schedule">
                <option value="">All dates</option>
                <option value="upcoming" @selected(request('time_filter') === 'upcoming')>Upcoming</option>
                <option value="past" @selected(request('time_filter') === 'past')>Past / Completed</option>
            </select>
        @endif
        @if($module === 'timetable')
            <select name="day" aria-label="Filter by day">
                <option value="">All days</option>
                @foreach(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'] as $dayOpt)<option value="{{ $dayOpt }}" @selected(request('day') === $dayOpt)>{{ $dayOpt }}</option>@endforeach
            </select>
            @if(isset($references['staff_id']) && $references['staff_id']->count() > 0)
                <select name="staff_id" aria-label="Filter by teacher"><option value="">All teachers</option>@foreach($references['staff_id'] as $option)<option value="{{ $option->id }}" @selected(request()->integer('staff_id') === (int) $option->id)>{{ $option->name }}</option>@endforeach</select>
            @endif
        @endif
        @if($module === 'students')
            <select name="status" aria-label="Filter by status">
                <option value="">All statuses</option>
                @foreach(['Enrolled', 'Inactive'] as $stOpt)<option value="{{ $stOpt }}" @selected(request('status') === $stOpt)>{{ $stOpt }}</option>@endforeach
            </select>
        @endif
        @if($module === 'attendance')
            @if(!empty($attendanceClasses) && $attendanceClasses->count() > 0)
                <select name="class_id" aria-label="Filter by class"><option value="">All classes</option>@foreach($attendanceClasses as $clOpt)<option value="{{ $clOpt->id }}" @selected(request()->integer('class_id') === (int) $clOpt->id)>{{ $clOpt->name }}</option>@endforeach</select>
            @endif
            <input type="date" name="day" value="{{ request('day') }}" aria-label="Filter by date" style="width:auto">
            <select name="status" aria-label="Filter by attendance status">
                <option value="">All statuses</option>
                @foreach(['Present', 'Absent', 'Late', 'Excused'] as $attOpt)<option value="{{ $attOpt }}" @selected(request('status') === $attOpt)>{{ $attOpt }}</option>@endforeach
            </select>
        @endif
        @if($module === 'staff')
            <select name="position" aria-label="Filter by position">
                <option value="">All positions</option>
                @foreach(['Teacher', 'Administrator', 'Accountant', 'Support'] as $posOpt)<option value="{{ $posOpt }}" @selected(request('position') === $posOpt)>{{ $posOpt }}</option>@endforeach
            </select>
        @endif
        @if($module === 'results')
            @if(!empty($resultClasses) && $resultClasses->count() > 0)
                <select name="class_id" aria-label="Filter by class"><option value="">All classes</option>@foreach($resultClasses as $clOpt)<option value="{{ $clOpt->id }}" @selected(request()->integer('class_id') === (int) $clOpt->id)>{{ $clOpt->name }}</option>@endforeach</select>
            @endif
            @if(isset($references['exam_id']) && $references['exam_id']->count() > 0)
                <select name="exam_id" aria-label="Filter by exam"><option value="">All exams</option>@foreach($references['exam_id'] as $exOpt)<option value="{{ $exOpt->id }}" @selected(request()->integer('exam_id') === (int) $exOpt->id)>{{ $exOpt->name }}</option>@endforeach</select>
            @endif
        @endif
        @if($module === 'health_records')
            @if(!empty($healthClasses) && $healthClasses->count() > 0)
                <select name="class_id" aria-label="Filter by class"><option value="">All classes</option>@foreach($healthClasses as $clOpt)<option value="{{ $clOpt->id }}" @selected(request()->integer('class_id') === (int) $clOpt->id)>{{ $clOpt->name }}</option>@endforeach</select>
            @endif
            <select name="blood_group" aria-label="Filter by blood group">
                <option value="">All blood groups</option>
                @foreach(['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'] as $bgOpt)<option value="{{ $bgOpt }}" @selected(request('blood_group') === $bgOpt)>{{ $bgOpt }}</option>@endforeach
            </select>
        @endif
        @if($module === 'ptm_meetings')
            @if(isset($references['staff_id']) && $references['staff_id']->count() > 0)
                <select name="staff_id" aria-label="Filter by teacher"><option value="">All teachers</option>@foreach($references['staff_id'] as $option)<option value="{{ $option->id }}" @selected(request()->integer('staff_id') === (int) $option->id)>{{ $option->name }}</option>@endforeach</select>
            @endif
            <input type="date" name="meeting_date" value="{{ request('meeting_date') }}" aria-label="Filter by meeting date" style="width:auto">
            <select name="status" aria-label="Filter by meeting status">
                <option value="">All statuses</option>
                @foreach(['Scheduled', 'Completed', 'Cancelled'] as $ptmOpt)<option value="{{ $ptmOpt }}" @selected(request('status') === $ptmOpt)>{{ $ptmOpt }}</option>@endforeach
            </select>
        @endif
        @if($module === 'chat_messages')
            <input type="text" name="participant" value="{{ request('participant') }}" placeholder="Filter by sender or recipient..." aria-label="Filter by participant" style="width:auto">
        @endif
        @if($module === 'competencies')
            @if(!empty($competencyClasses) && $competencyClasses->count() > 0)
                <select name="class_id" aria-label="Filter by class"><option value="">All classes</option>@foreach($competencyClasses as $clOpt)<option value="{{ $clOpt->id }}" @selected(request()->integer('class_id') === (int) $clOpt->id)>{{ $clOpt->name }}</option>@endforeach</select>
            @endif
            <select name="level" aria-label="Filter by proficiency level">
                <option value="">All levels</option>
                @foreach(['Emerging', 'Developing', 'Proficient', 'Exemplary'] as $lvOpt)<option value="{{ $lvOpt }}" @selected(request('level') === $lvOpt)>{{ $lvOpt }}</option>@endforeach
            </select>
        @endif
        @if($module === 'osm_evaluations')
            @if(isset($references['exam_id']) && $references['exam_id']->count() > 0)
                <select name="exam_id" aria-label="Filter by exam"><option value="">All exams</option>@foreach($references['exam_id'] as $exOpt)<option value="{{ $exOpt->id }}" @selected(request()->integer('exam_id') === (int) $exOpt->id)>{{ $exOpt->name }}</option>@endforeach</select>
            @endif
            <select name="status" aria-label="Filter by evaluation status">
                <option value="">All statuses</option>
                @foreach(['Pending', 'Checked', 'Moderated'] as $osmOpt)<option value="{{ $osmOpt }}" @selected(request('status') === $osmOpt)>{{ $osmOpt }}</option>@endforeach
            </select>
        @endif
        @if($module === 'fees')
            @if(!empty($feeClasses) && $feeClasses->count() > 0)
                <select name="class_id" aria-label="Filter by class"><option value="">All classes</option>@foreach($feeClasses as $clOpt)<option value="{{ $clOpt->id }}" @selected(request()->integer('class_id') === (int) $clOpt->id)>{{ $clOpt->name }}</option>@endforeach</select>
            @endif
            <select name="status" aria-label="Filter by fee status">
                <option value="">All statuses</option>
                @foreach(['Pending', 'Paid', 'Waived'] as $feeOpt)<option value="{{ $feeOpt }}" @selected(request('status') === $feeOpt)>{{ $feeOpt }}</option>@endforeach
            </select>
        @endif
        @if($module === 'library')
            <select name="availability" aria-label="Filter by availability">
                <option value="">All books</option>
                <option value="available" @selected(request('availability') === 'available')>Available now</option>
                <option value="out" @selected(request('availability') === 'out')>All copies issued</option>
            </select>
        @endif
        @if($module === 'notices')
            <select name="time_filter" aria-label="Filter by publish status">
                <option value="">All notices</option>
                <option value="published" @selected(request('time_filter') === 'published')>Published</option>
                <option value="scheduled" @selected(request('time_filter') === 'scheduled')>Scheduled</option>
            </select>
        @endif
        @if($module === 'leads')
            <select name="source" aria-label="Filter by source">
                <option value="">All sources</option>
                @foreach(['Website', 'Walk-in', 'Referral', 'Social Media'] as $srcOpt)<option value="{{ $srcOpt }}" @selected(request('source') === $srcOpt)>{{ $srcOpt }}</option>@endforeach
            </select>
            <select name="status" aria-label="Filter by lead status">
                <option value="">All statuses</option>
                @foreach(['New', 'Contacted', 'Visited', 'Converted', 'Closed'] as $ldOpt)<option value="{{ $ldOpt }}" @selected(request('status') === $ldOpt)>{{ $ldOpt }}</option>@endforeach
            </select>
        @endif
        @if($module === 'surveys')
            <select name="audience" aria-label="Filter by audience">
                <option value="">All audiences</option>
                @foreach(['Parents', 'Students', 'Staff'] as $audOpt)<option value="{{ $audOpt }}" @selected(request('audience') === $audOpt)>{{ $audOpt }}</option>@endforeach
            </select>
            <select name="status" aria-label="Filter by survey status">
                <option value="">All statuses</option>
                @foreach(['Active', 'Closed'] as $svOpt)<option value="{{ $svOpt }}" @selected(request('status') === $svOpt)>{{ $svOpt }}</option>@endforeach
            </select>
        @endif
        @if($module === 'accounts_ledger')
            <select name="entry_type" aria-label="Filter by entry type">
                <option value="">All types</option>
                @foreach(['Income', 'Expense'] as $etOpt)<option value="{{ $etOpt }}" @selected(request('entry_type') === $etOpt)>{{ $etOpt }}</option>@endforeach
            </select>
            <select name="payment_mode" aria-label="Filter by payment mode">
                <option value="">All modes</option>
                @foreach(['Cash', 'UPI', 'Bank Transfer', 'Cheque'] as $pmOpt)<option value="{{ $pmOpt }}" @selected(request('payment_mode') === $pmOpt)>{{ $pmOpt }}</option>@endforeach
            </select>
            <input type="date" name="from" value="{{ request('from') }}" aria-label="From date" style="width:auto">
            <input type="date" name="to" value="{{ request('to') }}" aria-label="To date" style="width:auto">
        @endif
        @if($module === 'payrolls')
            @if(isset($references['staff_id']) && $references['staff_id']->count() > 0)
                <select name="staff_id" aria-label="Filter by staff member"><option value="">All staff</option>@foreach($references['staff_id'] as $option)<option value="{{ $option->id }}" @selected(request()->integer('staff_id') === (int) $option->id)>{{ $option->name }}</option>@endforeach</select>
            @endif
            <input type="month" name="pay_month" value="{{ request('pay_month') }}" aria-label="Filter by pay month" style="width:auto">
            <select name="status" aria-label="Filter by payroll status">
                <option value="">All statuses</option>
                @foreach(['Pending', 'Paid'] as $prOpt)<option value="{{ $prOpt }}" @selected(request('status') === $prOpt)>{{ $prOpt }}</option>@endforeach
            </select>
        @endif
        @if($module === 'late_fine_rules')
            <select name="status" aria-label="Filter by rule status">
                <option value="">All statuses</option>
                @foreach(['Active', 'Inactive'] as $lfOpt)<option value="{{ $lfOpt }}" @selected(request('status') === $lfOpt)>{{ $lfOpt }}</option>@endforeach
            </select>
        @endif
        @if($module === 'hostels')
            <select name="room_type" aria-label="Filter by room type">
                <option value="">All room types</option>
                @foreach(['Dormitory', 'Single', 'Double', 'AC'] as $rtOpt)<option value="{{ $rtOpt }}" @selected(request('room_type') === $rtOpt)>{{ $rtOpt }}</option>@endforeach
            </select>
            <select name="availability" aria-label="Filter by bed availability">
                <option value="">All rooms</option>
                <option value="available" @selected(request('availability') === 'available')>Beds available</option>
                <option value="full" @selected(request('availability') === 'full')>Full</option>
            </select>
        @endif
        @if($module === 'inventory_items' && !empty($inventoryCategories) && $inventoryCategories->count() > 0)
            <select name="category" aria-label="Filter by category">
                <option value="">All categories</option>
                @foreach($inventoryCategories as $catOpt)<option value="{{ $catOpt }}" @selected(request('category') === $catOpt)>{{ $catOpt }}</option>@endforeach
            </select>
        @endif
        @if($module === 'assets')
            <select name="category" aria-label="Filter by asset category">
                <option value="">All categories</option>
                @foreach(['IT & Electronics', 'Furniture', 'Lab Equipment', 'Vehicles'] as $acOpt)<option value="{{ $acOpt }}" @selected(request('category') === $acOpt)>{{ $acOpt }}</option>@endforeach
            </select>
            <select name="status" aria-label="Filter by asset status">
                <option value="">All statuses</option>
                @foreach(['In Use', 'Maintenance', 'Retired'] as $asOpt)<option value="{{ $asOpt }}" @selected(request('status') === $asOpt)>{{ $asOpt }}</option>@endforeach
            </select>
        @endif
        @if($module === 'front_office')
            <select name="entry_type" aria-label="Filter by entry type">
                <option value="">All types</option>
                @foreach(['Visitor', 'Gate Pass', 'Postal', 'Phone Log'] as $foOpt)<option value="{{ $foOpt }}" @selected(request('entry_type') === $foOpt)>{{ $foOpt }}</option>@endforeach
            </select>
            <input type="date" name="visit_date" value="{{ request('visit_date') }}" aria-label="Filter by date" style="width:auto">
            <select name="status" aria-label="Filter by status">
                <option value="">All statuses</option>
                @foreach(['Approved', 'Pending', 'Completed'] as $foSt)<option value="{{ $foSt }}" @selected(request('status') === $foSt)>{{ $foSt }}</option>@endforeach
            </select>
        @endif
        @if($module === 'canteen_wallets')
            @if(!empty($canteenClasses) && $canteenClasses->count() > 0)
                <select name="class_id" aria-label="Filter by class"><option value="">All classes</option>@foreach($canteenClasses as $clOpt)<option value="{{ $clOpt->id }}" @selected(request()->integer('class_id') === (int) $clOpt->id)>{{ $clOpt->name }}</option>@endforeach</select>
            @endif
            <select name="status" aria-label="Filter by wallet status">
                <option value="">All statuses</option>
                @foreach(['Active', 'Frozen'] as $cwOpt)<option value="{{ $cwOpt }}" @selected(request('status') === $cwOpt)>{{ $cwOpt }}</option>@endforeach
            </select>
        @endif
        @if($module === 'labs')
            <select name="lab_type" aria-label="Filter by lab type">
                <option value="">All lab types</option>
                @foreach(['Science Lab', 'Computer Lab', 'Robotics Lab', 'Language Lab'] as $ltOpt)<option value="{{ $ltOpt }}" @selected(request('lab_type') === $ltOpt)>{{ $ltOpt }}</option>@endforeach
            </select>
            <select name="status" aria-label="Filter by lab status">
                <option value="">All statuses</option>
                @foreach(['Operational', 'Maintenance'] as $lbSt)<option value="{{ $lbSt }}" @selected(request('status') === $lbSt)>{{ $lbSt }}</option>@endforeach
            </select>
        @endif
        @if($module === 'rooms')
            <select name="room_type" aria-label="Filter by room type">
                <option value="">All room types</option>
                @foreach(['Classroom', 'Auditorium', 'Staff Room', 'Activity Hall'] as $rmOpt)<option value="{{ $rmOpt }}" @selected(request('room_type') === $rmOpt)>{{ $rmOpt }}</option>@endforeach
            </select>
            <select name="status" aria-label="Filter by room status">
                <option value="">All statuses</option>
                @foreach(['Available', 'Occupied', 'Maintenance'] as $rmSt)<option value="{{ $rmSt }}" @selected(request('status') === $rmSt)>{{ $rmSt }}</option>@endforeach
            </select>
        @endif
        @if($module === 'alumni')
            @if(!empty($alumniYears) && $alumniYears->count() > 0)
                <select name="graduation_year" aria-label="Filter by pass-out year"><option value="">All batches</option>@foreach($alumniYears as $yrOpt)<option value="{{ $yrOpt }}" @selected(request('graduation_year') === (string) $yrOpt)>{{ $yrOpt }}</option>@endforeach</select>
            @endif
            <select name="rsvp_status" aria-label="Filter by RSVP status">
                <option value="">All RSVP statuses</option>
                @foreach(['Registered', 'Attending', 'Waitlist'] as $alOpt)<option value="{{ $alOpt }}" @selected(request('rsvp_status') === $alOpt)>{{ $alOpt }}</option>@endforeach
            </select>
        @endif
        @if($module === 'school_pages')
            <select name="section_type" aria-label="Filter by section type">
                <option value="">All types</option>
                @foreach(['Website Page', 'Creative', 'Compliance'] as $spOpt)<option value="{{ $spOpt }}" @selected(request('section_type') === $spOpt)>{{ $spOpt }}</option>@endforeach
            </select>
            <select name="status" aria-label="Filter by page status">
                <option value="">All statuses</option>
                @foreach(['Published', 'Draft'] as $spSt)<option value="{{ $spSt }}" @selected(request('status') === $spSt)>{{ $spSt }}</option>@endforeach
            </select>
        @endif
        @if($module === 'biometric_devices')
            <select name="device_type" aria-label="Filter by device type">
                <option value="">All types</option>
                @foreach(['ZKTeco ADMS', 'eSSL ADMS', 'QR Scanner'] as $bdOpt)<option value="{{ $bdOpt }}" @selected(request('device_type') === $bdOpt)>{{ $bdOpt }}</option>@endforeach
            </select>
            <select name="status" aria-label="Filter by device status">
                <option value="">All statuses</option>
                @foreach(['Online', 'Offline'] as $bdSt)<option value="{{ $bdSt }}" @selected(request('status') === $bdSt)>{{ $bdSt }}</option>@endforeach
            </select>
        @endif
        @if($module === 'cctv_cameras')
            <select name="parent_consent" aria-label="Filter by parent consent">
                <option value="">All consent modes</option>
                @foreach(['Enabled', 'Restricted'] as $ccOpt)<option value="{{ $ccOpt }}" @selected(request('parent_consent') === $ccOpt)>{{ $ccOpt }}</option>@endforeach
            </select>
            <select name="status" aria-label="Filter by camera status">
                <option value="">All statuses</option>
                @foreach(['Active', 'Inactive'] as $ccSt)<option value="{{ $ccSt }}" @selected(request('status') === $ccSt)>{{ $ccSt }}</option>@endforeach
            </select>
        @endif
        @if($module === 'kb_articles')
            <select name="category" aria-label="Filter by FAQ category">
                <option value="">All categories</option>
                @foreach(['General', 'Admissions', 'Fees', 'Exams', 'Transport'] as $kbCat)<option value="{{ $kbCat }}" @selected(request('category') === $kbCat)>{{ $kbCat }}</option>@endforeach
            </select>
            <select name="status" aria-label="Filter by article status">
                <option value="">All statuses</option>
                @foreach(['Published', 'Draft'] as $kbSt)<option value="{{ $kbSt }}" @selected(request('status') === $kbSt)>{{ $kbSt }}</option>@endforeach
            </select>
        @endif
        <button class="button secondary">Apply</button>
        @if($module === 'inventory_items')
            <a class="button {{ request()->boolean('low_stock') ? 'primary' : 'secondary' }}" href="{{ route('erp.index', ['module' => 'inventory_items', 'low_stock' => request()->boolean('low_stock') ? null : 1] + request()->only('q', 'school', 'category')) }}">Low Stock Only</a>
        @elseif($module === 'health_records')
            <a class="button {{ request()->boolean('has_allergies') ? 'primary' : 'secondary' }}" href="{{ route('erp.index', ['module' => 'health_records', 'has_allergies' => request()->boolean('has_allergies') ? null : 1] + request()->only('q', 'school', 'class_id', 'blood_group')) }}">Allergies Only</a>
        @endif
        @if(request()->filled('q') || request()->filled('school') || request()->filled('class_id') || request()->filled('status') || request()->filled('position') || request()->filled('day') || request()->filled('staff_id') || request()->filled('time_filter') || request()->filled('exam_id') || request()->filled('material_type') || request()->filled('blood_group') || request()->filled('meeting_date') || request()->filled('participant') || request()->filled('question_type') || request()->filled('level') || request()->filled('platform') || request()->filled('availability') || request()->filled('source') || request()->filled('audience') || request()->filled('entry_type') || request()->filled('payment_mode') || request()->filled('from') || request()->filled('to') || request()->filled('pay_month') || request()->filled('room_type') || request()->filled('category') || request()->filled('visit_date') || request()->filled('lab_type') || request()->filled('rsvp_status') || request()->filled('graduation_year') || request()->filled('section_type') || request()->filled('device_type') || request()->filled('parent_consent') || request()->boolean('has_allergies') || request()->boolean('low_stock'))<a class="text-link" href="{{ route('erp.index', $module) }}">Clear</a>@endif
    </form>
    <div class="table-wrap"><table><thead><tr>@foreach($fields as [$label])<th scope="col">{{ $label }}</th>@endforeach @if($module === 'classes')<th scope="col">Students</th>@elseif($module === 'exams')<th scope="col">Results</th>@elseif($module === 'online_exams')<th scope="col">Questions</th>@elseif($module === 'online_courses')<th scope="col">Lessons</th>@elseif($module === 'library')<th scope="col">Available</th>@elseif($module === 'transport')<th scope="col">Boardings</th>@elseif($module === 'hostels')<th scope="col">Available</th>@elseif($module === 'labs')<th scope="col">Logs</th>@elseif($module === 'rooms')<th scope="col">Bookings</th>@endif <th scope="col">Actions</th></tr></thead>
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
            @elseif($module === 'late_fine_rules' && $field === 'grace_days')
                {{ (int) $value === 0 ? '0 days (immediate)' : (int) $value . ' ' . Str::plural('day', (int) $value) }}
            @elseif($module === 'late_fine_rules' && $field === 'max_fine')
                {{ (float) $value > 0 ? '₹' . number_format((float) $value, 2) : 'No cap' }}
            @elseif($module === 'surveys' && $field === 'nps_score')
                @php $nps = (int) $value; $npsTone = $nps >= 70 ? 'green' : ($nps >= 40 ? 'amber' : 'rose'); @endphp
                <span class="badge {{ $npsTone }}">{{ $nps }} / 100</span>
            @elseif($module === 'accounts_ledger' && $field === 'entry_type')
                <span class="badge {{ $value === 'Income' ? 'green' : 'rose' }}">{{ $value }}</span>
            @elseif($module === 'front_office' && $field === 'entry_type')
                @php $foTone = match ($value) { 'Visitor' => 'blue', 'Gate Pass' => 'amber', 'Postal' => 'cyan', default => 'gray' }; @endphp
                <span class="badge {{ $foTone }}">{{ $value }}</span>
            @elseif($module === 'alumni' && $field === 'rsvp_status')
                @php $alTone = match ($value) { 'Attending' => 'green', 'Waitlist' => 'amber', default => 'blue' }; @endphp
                <span class="badge {{ $alTone }}">{{ $value }}</span>
            @elseif($module === 'school_pages' && $field === 'section_type')
                @php $spTone = match ($value) { 'Compliance' => 'cyan', 'Creative' => 'amber', default => 'blue' }; @endphp
                <span class="badge {{ $spTone }}">{{ $value }}</span>
            @elseif($module === 'school_pages' && $field === 'slug')
                <code>/{{ $value }}</code>
            @elseif($module === 'biometric_devices' && in_array($field, ['serial_number', 'ip_address'], true))
                @if($value !== null && $value !== '')<code>{{ $value }}</code>@else — @endif
            @elseif($module === 'cctv_cameras' && $field === 'parent_consent')
                <span class="badge {{ $value === 'Enabled' ? 'green' : 'amber' }}">{{ $value }}</span>
            @elseif($module === 'cctv_cameras' && $field === 'stream_url')
                @if($value !== null && $value !== '')
                    @if(preg_match('/^https?:\/\//i', $value))<a class="text-link" href="{{ $value }}" target="_blank" rel="noopener">Open Stream</a>@else<code>{{ Str::limit($value, 32) }}</code>@endif
                @else — @endif
            @elseif($module === 'kb_articles' && $field === 'category')
                @php $kbTone = match ($value) { 'Fees' => 'green', 'Admissions' => 'blue', 'Exams' => 'amber', 'Transport' => 'cyan', default => 'gray' }; @endphp
                <span class="badge {{ $kbTone }}">{{ $value }}</span>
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
            @elseif(in_array($module, ['results', 'osm_evaluations'], true) && in_array($field, ['marks', 'marks_awarded'], true))
                @php
                    $exMax = (int) ($references['exam_id'][$record->exam_id]->maximum ?? 0);
                    $pct = $exMax > 0 ? round(((int) $value / $exMax) * 100, 1) : null;
                @endphp
                <strong>{{ $value }}</strong>@if($exMax > 0) <span style="color:var(--muted);font-size:12px">/ {{ $exMax }} ({{ $pct }}%)</span>@endif
            @elseif(in_array($module, ['study_materials', 'live_classes'], true) && in_array($field, ['resource_url', 'meeting_url'], true))
                @if(!empty($value) && preg_match('/^https?:\/\//i', (string) $value))
                    <a class="text-link" href="{{ $value }}" target="_blank" rel="noopener">{{ $module === 'live_classes' ? 'Join Session ↗' : 'Open Resource ↗' }}</a>
                @else
                    {{ $value ?: '—' }}
                @endif
            @elseif($module === 'health_records' && $field === 'blood_group')
                <span class="badge rose">{{ $value }}</span>
            @elseif($module === 'health_records' && $field === 'allergies')
                @if(!empty(trim((string) $value)))
                    <span class="badge amber">{{ $value }}</span>
                @else
                    <span style="color:var(--muted)">None</span>
                @endif
            @elseif($module === 'labs' && $field === 'lab_type')
                @php $lbTone = match ($value) { 'Science Lab' => 'green', 'Computer Lab' => 'indigo', 'Robotics Lab' => 'cyan', default => 'amber' }; @endphp
                <span class="badge {{ $lbTone }}">{{ $value }}</span>
            @elseif($module === 'study_materials' && $field === 'material_type')
                @php $smTone = match ($value) { 'PDF Notes' => 'indigo', 'Video Link' => 'cyan', 'Syllabus' => 'green', 'Question Bank' => 'amber', default => 'gray' }; @endphp
                <span class="badge {{ $smTone }}">{{ $value }}</span>
            @elseif($module === 'competencies' && $field === 'level')
                @php $lvCls = match ($value) { 'Exemplary' => 'green', 'Proficient' => 'cyan', 'Developing' => 'amber', default => 'rose' }; @endphp
                <span class="badge {{ $lvCls }}">{{ $value }}</span>
            @elseif($module === 'homework' && $field === 'due_date')
                {{ $value }}
                @if(!empty($value) && ($record->status ?? '') === 'Assigned' && (string) $value < today('Asia/Kolkata')->toDateString())
                    <span class="badge rose" style="margin-left:4px">Overdue</span>
                @endif
            @elseif($module === 'notices' && $field === 'day')
                {{ $value }}
                @if(!empty($value))
                    @php $isFutureNotice = (string) $value > today('Asia/Kolkata')->toDateString(); @endphp
                    <span class="badge {{ $isFutureNotice ? 'amber' : 'green' }}" style="margin-left:4px">{{ $isFutureNotice ? 'Scheduled' : 'Published' }}</span>
                @endif
            @else {{ $value }}
            @endif
            </td>
        @endforeach
        @if($module === 'classes')
            @php $clsStuCnt = (int) ($classStudentCounts[$record->id] ?? 0); @endphp
            <td><span class="badge {{ $clsStuCnt > 0 ? 'green' : 'gray' }}">{{ $clsStuCnt }} {{ Str::plural('student', $clsStuCnt) }}</span></td>
        @elseif($module === 'exams')
            @php $exResCnt = (int) ($examResultCounts[$record->id] ?? 0); @endphp
            <td><span class="badge {{ $exResCnt > 0 ? 'green' : 'gray' }}">{{ $exResCnt }} {{ Str::plural('result', $exResCnt) }}</span></td>
        @elseif($module === 'online_exams')
            @php $cbtQCnt = (int) ($cbtQuestionCounts[$record->id] ?? 0); @endphp
            <td><span class="badge {{ $cbtQCnt > 0 ? 'cyan' : 'gray' }}">{{ $cbtQCnt }} {{ Str::plural('question', $cbtQCnt) }}</span></td>
        @elseif($module === 'online_courses')
            @php $lmsLCnt = (int) ($lmsLessonCounts[$record->id] ?? 0); @endphp
            <td><span class="badge {{ $lmsLCnt > 0 ? 'cyan' : 'gray' }}">{{ $lmsLCnt }} {{ Str::plural('lesson', $lmsLCnt) }}</span></td>
        @elseif($module === 'library')
            @php
                $libIssued = (int) ($libraryIssuedCounts[$record->id] ?? 0);
                $libAvail = max(0, (int) ($record->copies ?? 0) - $libIssued);
            @endphp
            <td><span class="badge {{ $libAvail > 0 ? 'green' : 'rose' }}">{{ $libAvail }} / {{ (int) ($record->copies ?? 0) }}</span></td>
        @elseif($module === 'transport')
            @php $trBoardCnt = (int) ($transportBoardingCounts[$record->id] ?? 0); @endphp
            <td><span class="badge {{ $trBoardCnt > 0 ? 'cyan' : 'gray' }}">{{ $trBoardCnt }} {{ Str::plural('boarding', $trBoardCnt) }}</span></td>
        @elseif($module === 'hostels')
            @php $hsAvail = max(0, (int) ($record->capacity ?? 0) - (int) ($record->occupied ?? 0)); @endphp
            <td><span class="badge {{ $hsAvail > 0 ? 'green' : 'rose' }}">{{ $hsAvail }} / {{ (int) ($record->capacity ?? 0) }}</span></td>
        @elseif($module === 'labs')
            @php $lbLogCnt = (int) ($labLogCounts[$record->id] ?? 0); @endphp
            <td><span class="badge {{ $lbLogCnt > 0 ? 'cyan' : 'gray' }}">{{ $lbLogCnt }} {{ Str::plural('log', $lbLogCnt) }}</span></td>
        @elseif($module === 'rooms')
            @php $rmBookCnt = (int) ($roomBookingCounts[$record->id] ?? 0); @endphp
            <td><span class="badge {{ $rmBookCnt > 0 ? 'cyan' : 'gray' }}">{{ $rmBookCnt }} {{ Str::plural('booking', $rmBookCnt) }}</span></td>
        @endif
        <td><div class="row-actions">
            @if($module === 'exams' && auth()->user()->hasPermission('module.results'))
                <a class="text-link" href="{{ route('erp.index', ['module' => 'results', 'q' => $record->name]) }}">Results</a>
            @endif
            @if($module === 'classes' && auth()->user()->hasPermission('module.fees') && auth()->user()->hasPermission('records.write'))
                <a class="text-link" href="{{ route('suite.fees.workspace', ['tab' => 'assign', 'class_id' => $record->id]) }}">Assign Fees</a>
            @endif
            @if($module === 'leads' && $record->status !== 'Converted' && auth()->user()->hasPermission('records.write'))
                <form action="{{ route('suite.leads.convert', $record->id) }}" method="post">@csrf<button class="text-link" style="background:none;border:0;color:#16a34a">Convert → Student</button></form>
            @elseif($module === 'leads' && !empty($record->converted_student_id) && auth()->user()->hasPermission('module.students'))
                <a class="text-link" href="{{ route('suite.students.profile', $record->converted_student_id) }}">View Student</a>
            @elseif($module === 'staff' && auth()->user()->hasPermission('module.payrolls'))
                <a class="text-link" href="{{ route('erp.index', ['module' => 'payrolls', 'q' => $record->name]) }}">Payroll</a>
            @elseif($module === 'payrolls')
                <a class="text-link" href="{{ route('suite.payrolls.slip', $record->id) }}">Salary Slip</a>
            @elseif($module === 'online_courses')
                <a class="text-link" href="{{ route('suite.courses.manage', $record->id) }}">Lessons</a>
            @elseif($module === 'online_exams')
                @if(auth()->user()->hasPermission('records.write'))
                    <a class="text-link" href="{{ route('suite.exams.questions', $record->id) }}">Questions</a>
                @elseif(($record->status ?? '') === 'Published')
                    <a class="text-link" href="{{ route('suite.exams.attempt', $record->id) }}">Attempt</a>
                @else
                    <span class="badge gray">{{ $record->status ?? 'Closed' }}</span>
                @endif
            @elseif($module === 'students')
                <a class="text-link" href="{{ route('suite.students.profile', $record->id) }}">Profile</a>
                @if(auth()->user()->hasPermission('module.results'))
                    <a class="text-link" href="{{ route('suite.hpc', ['student_id' => $record->id]) }}">HPC</a>
                @endif
                @if(auth()->user()->hasPermission('module.fees') && auth()->user()->hasPermission('records.write'))
                    <a class="text-link" href="{{ route('suite.fees.workspace', ['tab' => 'collect', 'student_id' => $record->student_id ?? $record->id]) }}">Collect Fees</a>
                @endif
            @elseif($module === 'results')
                <a class="text-link" href="{{ route('suite.hpc', ['student_id' => $record->student_id]) }}">HPC</a>
            @elseif($module === 'health_records' && auth()->user()->hasPermission('module.students'))
                <a class="text-link" href="{{ route('suite.students.profile', ['id' => $record->student_id, 'tab' => 'health']) }}">Profile</a>
            @elseif($module === 'ptm_meetings' && auth()->user()->hasPermission('module.students'))
                <a class="text-link" href="{{ route('suite.students.profile', $record->student_id) }}">Profile</a>
            @elseif($module === 'chat_messages' && auth()->user()->hasPermission('records.write'))
                @php $replySubject = str_starts_with((string) $record->name, 'Re: ') ? $record->name : 'Re: ' . $record->name; @endphp
                <a class="text-link" href="{{ route('erp.index', ['module' => 'chat_messages', 'new' => 1, 'reply_to' => $record->sender_name, 'subject' => $replySubject]) }}#record-form">Reply</a>
            @elseif($module === 'competencies' && auth()->user()->hasPermission('module.results'))
                <a class="text-link" href="{{ route('suite.hpc', ['student_id' => $record->student_id]) }}">HPC</a>
            @elseif($module === 'fees' && ($record->status ?? '') === 'Pending' && auth()->user()->hasPermission('records.write'))
                <a class="text-link" href="{{ route('suite.fees.workspace', ['tab' => 'collect', 'student_id' => $record->student_id]) }}">Collect</a>
            @elseif($module === 'library')
                <a class="text-link" href="{{ route('suite.library-issues') }}">Circulation</a>
            @elseif($module === 'transport')
                <a class="text-link" href="{{ route('suite.transport-boarding') }}">Boarding Log</a>
            @elseif($module === 'canteen_wallets' && auth()->user()->hasPermission('module.students'))
                <a class="text-link" href="{{ route('suite.students.profile', $record->student_id) }}">Profile</a>
            @elseif($module === 'labs')
                <a class="text-link" href="{{ route('suite.lab-desk') }}">Lab Desk</a>
            @elseif($module === 'rooms')
                <a class="text-link" href="{{ route('suite.room-bookings') }}">Bookings</a>
            @elseif($module === 'alumni')
                <a class="text-link" href="{{ route('suite.reunions') }}">Reunions</a>
            @elseif($module === 'biometric_devices' && auth()->user()->hasPermission('module.attendance'))
                <a class="text-link" href="{{ route('suite.smart-attendance') }}">Attendance</a>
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
        <tr><td colspan="{{ count($fields) + (in_array($module, ['classes', 'exams', 'online_exams', 'online_courses', 'library', 'transport', 'hostels', 'labs', 'rooms'], true) ? 2 : 1) }}" class="empty">No records found.</td></tr>
    @endforelse
    </tbody></table></div>
    @if($records->hasPages())<div class="pagination">{{ $records->links() }}</div>@endif
</section>
@endsection



