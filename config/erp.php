<?php

return [
    'schools' => ['Schools', 'school', 'blue', 'Platform', [
        'name' => ['School name', 'text'], 'city' => ['City', 'text'], 'email' => ['Contact email', 'email'], 'status' => ['Status', ['Active', 'Inactive']],
    ]],
    'classes' => ['Classes', 'layers', 'violet', 'Academics', [
        'school_id' => ['School', '@schools'], 'name' => ['Class and section', 'text'], 'year' => ['Academic year', 'text'],
    ]],
    'students' => ['Students', 'users', 'blue', 'Academics', [
        'school_id' => ['School', '@schools'], 'class_id' => ['Class', '@classes'], 'name' => ['Student name', 'text'], 'admission' => ['Admission number', 'text'], 'guardian' => ['Guardian name', 'text'], 'phone' => ['Guardian phone', 'text'], 'status' => ['Status', ['Enrolled', 'Inactive']],
    ]],
    'staff' => ['Staff', 'badge', 'violet', 'Academics', [
        'school_id' => ['School', '@schools'], 'name' => ['Staff name', 'text'], 'email' => ['Email', 'email'], 'position' => ['Position', ['Teacher', 'Administrator', 'Accountant', 'Support']],
    ]],
    'attendance' => ['Attendance', 'check', 'green', 'Academics', [
        'school_id' => ['School', '@schools'], 'student_id' => ['Student', '@students'], 'day' => ['Date', 'date'], 'status' => ['Status', ['Present', 'Absent', 'Late', 'Excused']],
    ]],
    'timetable' => ['Timetable', 'calendar', 'blue', 'Academics', [
        'school_id' => ['School', '@schools'], 'class_id' => ['Class', '@classes'], 'staff_id' => ['Teacher', '@staff'], 'name' => ['Subject', 'text'], 'day' => ['Day', ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']], 'starts' => ['Starts', 'time'], 'ends' => ['Ends', 'time'],
    ]],
    'exams' => ['Exams', 'file', 'amber', 'Academics', [
        'school_id' => ['School', '@schools'], 'class_id' => ['Class', '@classes'], 'name' => ['Exam / subject', 'text'], 'day' => ['Exam date', 'date'], 'maximum' => ['Maximum marks', 'integer'],
    ]],
    'results' => ['Results', 'chart', 'violet', 'Academics', [
        'school_id' => ['School', '@schools'], 'exam_id' => ['Exam', '@exams'], 'student_id' => ['Student', '@students'], 'marks' => ['Marks obtained', 'integer'],
    ]],
    'fees' => ['Fees', 'wallet', 'green', 'Operations', [
        'school_id' => ['School', '@schools'], 'student_id' => ['Student', '@students'], 'name' => ['Fee description', 'text'], 'amount' => ['Amount (₹)', 'money'], 'day' => ['Due date', 'date'], 'status' => ['Status', ['Pending', 'Paid', 'Waived']],
    ]],
    'library' => ['Library', 'book', 'teal', 'Operations', [
        'school_id' => ['School', '@schools'], 'name' => ['Book title', 'text'], 'author' => ['Author', 'text'], 'copies' => ['Copies', 'integer'],
    ]],
    'transport' => ['Transport', 'bus', 'amber', 'Operations', [
        'school_id' => ['School', '@schools'], 'name' => ['Route name', 'text'], 'vehicle' => ['Vehicle number', 'text'], 'driver' => ['Driver name', 'text'],
    ]],
    'notices' => ['Notices', 'bell', 'rose', 'Operations', [
        'school_id' => ['School', '@schools'], 'name' => ['Notice title', 'text'], 'body' => ['Message', 'textarea'], 'day' => ['Publish date', 'date'],
    ]],
    'homework' => ['Homework', 'book', 'blue', 'Academics', [
        'school_id' => ['School', '@schools'], 'class_id' => ['Class', '@classes'], 'subject' => ['Subject', 'text'], 'name' => ['Assignment title', 'text'], 'description' => ['Instructions', '?textarea'], 'due_date' => ['Due date', 'date'], 'status' => ['Status', ['Assigned', 'Submitted', 'Graded']],
    ]],
    'lesson_plans' => ['Lesson Planner', 'calendar', 'teal', 'Academics', [
        'school_id' => ['School', '@schools'], 'class_id' => ['Class', '@classes'], 'staff_id' => ['Teacher', '@staff'], 'subject' => ['Subject', 'text'], 'name' => ['Lesson topic', 'text'], 'plan_date' => ['Planned date', 'date'], 'status' => ['Status', ['Planned', 'In Progress', 'Completed']],
    ]],
    'study_materials' => ['Study Center', 'file', 'violet', 'Academics', [
        'school_id' => ['School', '@schools'], 'class_id' => ['Class', '@classes'], 'name' => ['Material title', 'text'], 'material_type' => ['Type', ['PDF Notes', 'Video Link', 'Syllabus', 'Question Bank']], 'resource_url' => ['Resource URL', '?text'], 'description' => ['Summary', '?textarea'],
    ]],
    'leads' => ['Lead Management', 'users', 'amber', 'Operations', [
        'school_id' => ['School', '@schools'], 'name' => ['Applicant name', 'text'], 'phone' => ['Phone', 'text'], 'email' => ['Email', '?email'], 'target_class' => ['Target class', '?text'], 'source' => ['Source', ['Website', 'Walk-in', 'Referral', 'Social Media']], 'status' => ['Status', ['New', 'Contacted', 'Visited', 'Converted', 'Closed']], 'notes' => ['Notes', '?textarea'],
    ]],
    'health_records' => ['Health Records', 'shield', 'rose', 'Academics', [
        'school_id' => ['School', '@schools'], 'student_id' => ['Student', '@students'], 'blood_group' => ['Blood group', ['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-']], 'allergies' => ['Allergies', '?text'], 'height_cm' => ['Height (cm)', '?integer'], 'weight_kg' => ['Weight (kg)', '?integer'], 'checkup_date' => ['Checkup date', 'date'], 'notes' => ['Medical notes', '?textarea'],
    ]],
    'ptm_meetings' => ['PTM Meetings', 'users', 'green', 'Academics', [
        'school_id' => ['School', '@schools'], 'student_id' => ['Student', '@students'], 'staff_id' => ['Teacher', '@staff'], 'meeting_date' => ['Meeting date', 'date'], 'slot_time' => ['Time slot', 'text'], 'status' => ['Status', ['Scheduled', 'Completed', 'Cancelled']], 'notes' => ['Feedback', '?textarea'],
    ]],
    'chat_messages' => ['Student-Teacher Chat', 'mail', 'cyan', 'Academics', [
        'school_id' => ['School', '@schools'], 'sender_name' => ['From', 'text'], 'recipient_name' => ['To', 'text'], 'name' => ['Subject', 'text'], 'message' => ['Message', 'textarea'],
    ]],
    'surveys' => ['Surveys & Feedback', 'chart', 'amber', 'Operations', [
        'school_id' => ['School', '@schools'], 'name' => ['Survey title', 'text'], 'question' => ['Question', 'text'], 'audience' => ['Audience', ['Parents', 'Students', 'Staff']], 'nps_score' => ['NPS Score (0-100)', 'integer'], 'responses_count' => ['Responses', 'integer'], 'status' => ['Status', ['Active', 'Closed']],
    ]],
    'online_exams' => ['Online Exams (CBT)', 'check', 'violet', 'Academics', [
        'school_id' => ['School', '@schools'], 'class_id' => ['Class', '@classes'], 'name' => ['Exam title', 'text'], 'question_type' => ['Type', ['MCQ', 'True/False', 'Short Answer', 'Mixed']], 'duration_minutes' => ['Duration (min)', 'integer'], 'maximum' => ['Maximum marks', 'integer'], 'exam_date' => ['Exam date', 'date'], 'status' => ['Status', ['Draft', 'Published', 'Closed']],
    ]],
    'competencies' => ['CBC & Assessments', 'layers', 'teal', 'Academics', [
        'school_id' => ['School', '@schools'], 'student_id' => ['Student', '@students'], 'domain' => ['Domain', 'text'], 'name' => ['Competency / Skill', 'text'], 'level' => ['Proficiency', ['Emerging', 'Developing', 'Proficient', 'Exemplary']], 'remarks' => ['Remarks', '?textarea'],
    ]],
    'osm_evaluations' => ['Digital Evaluation (OSM)', 'file', 'amber', 'Academics', [
        'school_id' => ['School', '@schools'], 'exam_id' => ['Exam', '@exams'], 'student_id' => ['Student', '@students'], 'name' => ['Evaluator / Sheet Code', 'text'], 'marks_awarded' => ['Marks awarded', 'integer'], 'status' => ['Status', ['Pending', 'Checked', 'Moderated']], 'annotations' => ['Annotations', '?textarea'],
    ]],
    'online_courses' => ['Online Courses (LMS)', 'book', 'blue', 'Academics', [
        'school_id' => ['School', '@schools'], 'class_id' => ['Class', '?@classes'], 'name' => ['Course title', 'text'], 'instructor' => ['Instructor', 'text'], 'price' => ['Price (₹)', 'money'], 'due_date' => ['Due date', '?date'], 'status' => ['Status', ['Draft', 'Published', 'Archived']], 'description' => ['Description', '?textarea'],
    ]],
    'live_classes' => ['Live Classes', 'globe', 'rose', 'Academics', [
        'school_id' => ['School', '@schools'], 'class_id' => ['Class', '@classes'], 'staff_id' => ['Teacher', '@staff'], 'name' => ['Topic', 'text'], 'platform' => ['Platform', ['Google Meet', 'Zoom', 'Jitsi', 'MS Teams']], 'meeting_url' => ['Meeting URL', 'text'], 'class_date' => ['Date', 'date'], 'starts_at' => ['Starts at', 'time'], 'status' => ['Status', ['Scheduled', 'Live', 'Completed']],
    ]],
    'accounts_ledger' => ['Accounts & Finance', 'wallet', 'green', 'Operations', [
        'school_id' => ['School', '@schools'], 'entry_type' => ['Type', ['Income', 'Expense']], 'category' => ['Category', 'text'], 'name' => ['Description', 'text'], 'amount' => ['Amount (₹)', 'money'], 'entry_date' => ['Date', 'date'], 'payment_mode' => ['Mode', ['Cash', 'UPI', 'Bank Transfer', 'Cheque']],
    ]],
    'payrolls' => ['Staff Payroll', 'badge', 'violet', 'Operations', [
        'school_id' => ['School', '@schools'], 'staff_id' => ['Staff member', '@staff'], 'name' => ['Pay month (YYYY-MM)', 'text'], 'basic_salary' => ['Basic salary (₹)', 'money'], 'allowances' => ['Allowances (₹)', 'money'], 'deductions' => ['Deductions (₹)', 'money'], 'net_salary' => ['Net salary (₹)', 'money'], 'status' => ['Status', ['Pending', 'Paid']],
    ]],
    'late_fine_rules' => ['Late Fine Rules', 'alert', 'amber', 'Operations', [
        'school_id' => ['School', '@schools'], 'name' => ['Rule name', 'text'], 'grace_days' => ['Grace days', 'integer'], 'fine_per_day' => ['Fine per day (₹)', 'money'], 'max_fine' => ['Max fine (₹)', 'money'], 'status' => ['Status', ['Active', 'Inactive']],
    ]],
    'hostels' => ['Hostel', 'school', 'cyan', 'Operations', [
        'school_id' => ['School', '@schools'], 'name' => ['Hostel & room', 'text'], 'room_type' => ['Room type', ['Dormitory', 'Single', 'Double', 'AC']], 'capacity' => ['Bed capacity', 'integer'], 'occupied' => ['Occupied beds', 'integer'], 'monthly_fee' => ['Monthly fee (₹)', 'money'], 'warden' => ['Warden', '?text'],
    ]],
    'inventory_items' => ['Inventory', 'package', 'teal', 'Operations', [
        'school_id' => ['School', '@schools'], 'name' => ['Item name', 'text'], 'category' => ['Category', 'text'], 'quantity' => ['Quantity', 'integer'], 'reorder_level' => ['Low-stock alert', 'integer'], 'unit_cost' => ['Unit cost (₹)', 'money'], 'supplier' => ['Supplier', '?text'],
    ]],
    'assets' => ['Asset Management', 'server', 'blue', 'Operations', [
        'school_id' => ['School', '@schools'], 'name' => ['Asset name', 'text'], 'asset_code' => ['Asset code', 'text'], 'category' => ['Category', ['IT & Electronics', 'Furniture', 'Lab Equipment', 'Vehicles']], 'location' => ['Location', '?text'], 'purchase_value' => ['Value (₹)', 'money'], 'status' => ['Status', ['In Use', 'Maintenance', 'Retired']],
    ]],
    'front_office' => ['Front Office', 'shield', 'violet', 'Operations', [
        'school_id' => ['School', '@schools'], 'entry_type' => ['Type', ['Visitor', 'Gate Pass', 'Postal', 'Phone Log']], 'name' => ['Person name', 'text'], 'phone' => ['Phone', '?text'], 'purpose' => ['Purpose', 'text'], 'visit_date' => ['Date', 'date'], 'status' => ['Status', ['Approved', 'Pending', 'Completed']],
    ]],
    'canteen_wallets' => ['Canteen & Cashless', 'wallet', 'amber', 'Operations', [
        'school_id' => ['School', '@schools'], 'student_id' => ['Student', '@students'], 'balance' => ['Wallet balance (₹)', 'money'], 'daily_limit' => ['Daily limit (₹)', 'money'], 'status' => ['Status', ['Active', 'Frozen']],
    ]],
    'labs' => ['Lab Management', 'puzzle', 'green', 'Operations', [
        'school_id' => ['School', '@schools'], 'name' => ['Lab name', 'text'], 'lab_type' => ['Type', ['Science Lab', 'Computer Lab', 'Robotics Lab', 'Language Lab']], 'in_charge' => ['In-charge', 'text'], 'benches' => ['Benches / PCs', 'integer'], 'safety_rules' => ['Safety rules', '?textarea'], 'status' => ['Status', ['Operational', 'Maintenance']],
    ]],
    'rooms' => ['Classrooms & Rooms', 'grid', 'blue', 'Operations', [
        'school_id' => ['School', '@schools'], 'name' => ['Room name / no', 'text'], 'room_type' => ['Room type', ['Classroom', 'Auditorium', 'Staff Room', 'Activity Hall']], 'capacity' => ['Capacity', 'integer'], 'floor' => ['Floor', 'text'], 'status' => ['Status', ['Available', 'Occupied', 'Maintenance']],
    ]],
    'alumni' => ['Alumni & Reunions', 'users', 'violet', 'Operations', [
        'school_id' => ['School', '@schools'], 'name' => ['Alumnus name', 'text'], 'graduation_year' => ['Pass-out year', 'text'], 'email' => ['Email', '?email'], 'phone' => ['Phone', '?text'], 'occupation' => ['Occupation', '?text'], 'rsvp_status' => ['Reunion RSVP', ['Registered', 'Attending', 'Waitlist']],
    ]],
    'school_pages' => ['Website & Compliance', 'globe', 'cyan', 'Operations', [
        'school_id' => ['School', '@schools'], 'name' => ['Page / Policy title', 'text'], 'slug' => ['Slug', 'text'], 'section_type' => ['Type', ['Website Page', 'Creative', 'Compliance']], 'body' => ['Content', 'textarea'], 'status' => ['Status', ['Published', 'Draft']],
    ]],
    'biometric_devices' => ['Biometric & QR Devices', 'check', 'teal', 'Operations', [
        'school_id' => ['School', '@schools'], 'name' => ['Device label', 'text'], 'device_type' => ['Type', ['ZKTeco ADMS', 'eSSL ADMS', 'QR Scanner']], 'serial_number' => ['Serial number', 'text'], 'ip_address' => ['IP address', '?text'], 'status' => ['Status', ['Online', 'Offline']],
    ]],
    'cctv_cameras' => ['CCTV Surveillance', 'eye', 'rose', 'Operations', [
        'school_id' => ['School', '@schools'], 'name' => ['Camera label', 'text'], 'location' => ['Location', 'text'], 'stream_url' => ['Stream URL', '?text'], 'parent_consent' => ['Parent consent', ['Enabled', 'Restricted']], 'status' => ['Status', ['Active', 'Inactive']],
    ]],
    'kb_articles' => ['Knowledge Base & FAQ', 'book', 'amber', 'Operations', [
        'school_id' => ['School', '?@schools'], 'category' => ['Category', ['General', 'Admissions', 'Fees', 'Exams', 'Transport']], 'name' => ['Question / Title', 'text'], 'answer' => ['Answer', 'textarea'], 'status' => ['Status', ['Published', 'Draft']],
    ]],
];
