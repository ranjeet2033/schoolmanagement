<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('fee_assignment_batches')) {
            Schema::create('fee_assignment_batches', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->string('batch_key', 100)->unique();
                $table->string('name', 150);
                $table->decimal('amount', 12, 2);
                $table->date('due_date');
                $table->unsignedInteger('assigned_count')->default(0);
                $table->string('created_by')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('fees', function (Blueprint $table) {
            if (!Schema::hasColumn('fees', 'assignment_batch_id')) {
                $table->unsignedBigInteger('assignment_batch_id')->nullable()->after('school_id')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('fees', function (Blueprint $table) {
            if (Schema::hasColumn('fees', 'assignment_batch_id')) {
                $table->dropColumn('assignment_batch_id');
            }
        });
        Schema::dropIfExists('fee_assignment_batches');
    }
};
