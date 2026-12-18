<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('import_batches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->string('module'); // students | staff | fees | classes
            $t->string('file_name');
            $t->unsignedInteger('rows_count')->default(0);
            $t->longText('inserted_ids')->nullable();
            $t->string('created_by')->default('Admin');
            $t->timestamp('undone_at')->nullable();
            $t->timestamps();
        });

        Schema::create('settings_history', function (Blueprint $t) {
            $t->id();
            $t->string('setting_key');
            $t->text('old_value')->nullable();
            $t->text('new_value')->nullable();
            $t->string('changed_by')->default('Super Admin');
            $t->timestamp('reverted_at')->nullable();
            $t->timestamps();
        });

        Schema::table('students', function (Blueprint $t) {
            $t->timestamp('deleted_at')->nullable()->after('updated_at');
        });
    }

    public function down(): void
    {
        Schema::table('students', fn (Blueprint $t) => $t->dropColumn('deleted_at'));
        Schema::dropIfExists('settings_history');
        Schema::dropIfExists('import_batches');
    }
};
