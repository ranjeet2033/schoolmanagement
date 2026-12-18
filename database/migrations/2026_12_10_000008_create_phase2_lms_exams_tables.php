<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('online_exams', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $t->string('name'); // exam title
            $t->string('question_type')->default('MCQ');
            $t->unsignedInteger('duration_minutes')->default(45);
            $t->unsignedInteger('maximum')->default(100);
            $t->date('exam_date');
            $t->string('status')->default('Published');
            $t->timestamps();
        });

        Schema::create('online_exam_questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('online_exam_id')->constrained('online_exams')->cascadeOnDelete();
            $t->text('question');
            $t->string('option_a');
            $t->string('option_b');
            $t->string('option_c')->nullable();
            $t->string('option_d')->nullable();
            $t->string('correct_option')->default('A');
            $t->unsignedInteger('marks')->default(5);
            $t->timestamps();
        });

        Schema::create('competencies', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $t->string('domain'); // e.g. Numeracy, Literacy, Leadership
            $t->string('name'); // competency / skill
            $t->string('level')->default('Proficient'); // Emerging, Developing, Proficient, Exemplary
            $t->text('remarks')->nullable();
            $t->timestamps();
        });

        Schema::create('osm_evaluations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $t->string('name'); // evaluator / sheet code
            $t->unsignedInteger('marks_awarded')->default(0);
            $t->string('status')->default('Pending');
            $t->text('annotations')->nullable();
            $t->timestamps();
        });

        Schema::create('online_courses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->foreignId('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $t->string('name'); // course title
            $t->string('instructor');
            $t->decimal('price', 10, 2)->default(0);
            $t->date('due_date')->nullable();
            $t->string('status')->default('Published');
            $t->text('description')->nullable();
            $t->timestamps();
        });

        Schema::create('course_lessons', function (Blueprint $t) {
            $t->id();
            $t->foreignId('online_course_id')->constrained('online_courses')->cascadeOnDelete();
            $t->string('title');
            $t->string('lesson_type')->default('Video');
            $t->string('content_url')->nullable();
            $t->unsignedInteger('duration_min')->default(15);
            $t->timestamps();
        });

        Schema::create('live_classes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $t->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $t->string('name'); // topic
            $t->string('platform')->default('Google Meet');
            $t->string('meeting_url');
            $t->date('class_date');
            $t->time('starts_at');
            $t->string('status')->default('Scheduled');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['live_classes', 'course_lessons', 'online_courses', 'osm_evaluations', 'competencies', 'online_exam_questions', 'online_exams'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
