<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('course_enrollments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('online_course_id')->constrained('online_courses')->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $t->unsignedInteger('progress_percent')->default(0);
            $t->string('coupon_code')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('online_exam_attempts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('online_exam_id')->constrained('online_exams')->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $t->unsignedInteger('score')->default(0);
            $t->unsignedInteger('total_marks')->default(0);
            $t->longText('answers')->nullable();
            $t->timestamps();
        });

        Schema::create('lab_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lab_id')->constrained('labs')->cascadeOnDelete();
            $t->string('log_type')->default('Practical'); // Practical | Apparatus Issue | Incident
            $t->string('title');
            $t->string('person_name');
            $t->string('status')->default('Issued'); // Issued | Returned | Resolved | Completed
            $t->date('log_date');
            $t->timestamps();
        });

        Schema::create('room_bookings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $t->string('requested_by');
            $t->string('purpose');
            $t->date('booking_date');
            $t->string('time_slot');
            $t->string('booking_type')->default('Booking'); // Booking | Maintenance
            $t->string('status')->default('Pending'); // Pending | Approved | Rejected | Resolved
            $t->timestamps();
        });

        Schema::create('reunion_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->string('title');
            $t->string('slug')->unique();
            $t->date('event_date');
            $t->string('venue');
            $t->unsignedInteger('capacity')->default(100);
            $t->timestamps();
        });

        Schema::create('reunion_rsvps', function (Blueprint $t) {
            $t->id();
            $t->foreignId('reunion_event_id')->constrained('reunion_events')->cascadeOnDelete();
            $t->string('name');
            $t->string('email');
            $t->string('graduation_year');
            $t->string('status')->default('Confirmed'); // Confirmed | Waitlist | Checked In
            $t->string('pass_code');
            $t->timestamps();
        });

        Schema::create('canteen_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->string('name');
            $t->decimal('price', 10, 2);
            $t->unsignedInteger('stock')->default(50);
            $t->string('supplier')->nullable();
            $t->timestamps();
        });

        Schema::create('library_issues', function (Blueprint $t) {
            $t->id();
            $t->foreignId('library_id')->constrained('library')->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $t->string('isbn')->nullable();
            $t->date('issued_at');
            $t->date('due_at');
            $t->timestamp('returned_at')->nullable();
            $t->timestamps();
        });

        Schema::create('transport_boardings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('transport_id')->constrained('transport')->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $t->date('boarding_date');
            $t->string('direction')->default('Pickup'); // Pickup | Drop
            $t->string('status')->default('Boarded');
            $t->timestamps();
        });

        Schema::create('hostel_allocations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('hostel_id')->constrained('hostels')->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $t->string('bed_number');
            $t->date('allocated_at');
            $t->string('status')->default('Active');
            $t->timestamps();
        });

        Schema::create('student_promotions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->foreignId('from_class_id')->constrained('classes')->cascadeOnDelete();
            $t->foreignId('to_class_id')->constrained('classes')->cascadeOnDelete();
            $t->longText('student_ids');
            $t->string('promoted_by');
            $t->timestamp('undone_at')->nullable();
            $t->timestamps();
        });

        Schema::create('biometric_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
            $t->string('device_serial');
            $t->string('punch_mode')->default('Fingerprint'); // Fingerprint | QR | Face
            $t->timestamp('punched_at');
            $t->timestamps();
        });

        Schema::create('saved_report_views', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('report_tab');
            $t->string('filters_query')->nullable();
            $t->string('created_by');
            $t->timestamps();
        });

        Schema::table('fees', function (Blueprint $t) {
            $t->string('revert_reason')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('fees', fn (Blueprint $t) => $t->dropColumn('revert_reason'));
        foreach ([
            'saved_report_views', 'biometric_logs', 'student_promotions', 'hostel_allocations',
            'transport_boardings', 'library_issues', 'canteen_items', 'reunion_rsvps',
            'reunion_events', 'room_bookings', 'lab_logs', 'online_exam_attempts', 'course_enrollments',
        ] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
