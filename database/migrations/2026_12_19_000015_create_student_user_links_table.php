<?php

use App\Support\StudentLinkResolver;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('student_user_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('relationship', 30)->default('student'); // student, guardian
            $table->dateTime('verified_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'student_id']);
        });

        Schema::create('student_link_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('reason', 50); // ambiguous_name, unmatched
            $table->text('candidate_student_ids')->nullable();
            $table->string('status', 20)->default('pending'); // pending, resolved
            $table->unsignedBigInteger('resolved_by')->nullable();
            $table->dateTime('resolved_at')->nullable();
            $table->timestamps();
        });

        StudentLinkResolver::migrateLegacyLinks();
    }

    public function down(): void
    {
        Schema::dropIfExists('student_link_reviews');
        Schema::dropIfExists('student_user_links');
    }
};
