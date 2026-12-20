<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('saved_report_views', function (Blueprint $table) {
            if (!Schema::hasColumn('saved_report_views', 'school_id')) {
                $table->unsignedBigInteger('school_id')->nullable()->after('id')->index();
            }
            if (!Schema::hasColumn('saved_report_views', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->after('school_id')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('saved_report_views', function (Blueprint $table) {
            foreach (['user_id', 'school_id'] as $col) {
                if (Schema::hasColumn('saved_report_views', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
