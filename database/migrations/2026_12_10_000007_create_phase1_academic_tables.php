<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('homework', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $t->string('subject');
            $t->string('name'); // title
            $t->text('description')->nullable();
            $t->date('due_date');
            $t->string('status')->default('Assigned');
            $t->timestamps();
        });

        Schema::create('lesson_plans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $t->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $t->string('subject');
            $t->string('name'); // topic
            $t->date('plan_date');
            $t->string('status')->default('Planned');
            $t->timestamps();
        });

        Schema::create('study_materials', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $t->string('name'); // title
            $t->string('material_type')->default('PDF Notes');
            $t->string('resource_url')->nullable();
            $t->text('description')->nullable();
            $t->timestamps();
        });

        Schema::create('leads', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->string('name');
            $t->string('phone');
            $t->string('email')->nullable();
            $t->string('target_class')->nullable();
            $t->string('source')->default('Website');
            $t->string('status')->default('New');
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('health_records', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $t->string('blood_group')->default('O+');
            $t->string('allergies')->nullable();
            $t->unsignedInteger('height_cm')->nullable();
            $t->unsignedInteger('weight_kg')->nullable();
            $t->date('checkup_date');
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('ptm_meetings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $t->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $t->date('meeting_date');
            $t->string('slot_time')->default('10:00 AM');
            $t->string('status')->default('Scheduled');
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('chat_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->string('sender_name');
            $t->string('recipient_name');
            $t->string('name'); // subject
            $t->text('message');
            $t->boolean('is_read')->default(false);
            $t->timestamps();
        });

        Schema::create('surveys', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->string('name'); // title
            $t->string('question');
            $t->string('audience')->default('Parents');
            $t->unsignedInteger('nps_score')->default(0);
            $t->unsignedInteger('responses_count')->default(0);
            $t->string('status')->default('Active');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['surveys', 'chat_messages', 'ptm_meetings', 'health_records', 'leads', 'study_materials', 'lesson_plans', 'homework'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
