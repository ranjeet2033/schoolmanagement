<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('issued_certificates')) {
            Schema::create('issued_certificates', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->unsignedBigInteger('student_id')->index();
                $table->unsignedBigInteger('issued_by')->nullable();
                $table->string('certificate_code', 64)->unique();
                $table->string('template_name', 150);
                $table->string('academic_session', 40)->default('2026–27');
                $table->date('issue_date');
                $table->string('purpose', 255)->nullable();
                $table->text('remarks')->nullable();
                $table->string('signatory', 100)->default('Principal');
                $table->string('status', 30)->default('issued');
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('issued_certificates');
    }
};
