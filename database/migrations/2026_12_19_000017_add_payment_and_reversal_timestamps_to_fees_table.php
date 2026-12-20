<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fees', function (Blueprint $table) {
            if (!Schema::hasColumn('fees', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('status');
            }
            if (!Schema::hasColumn('fees', 'reverted_at')) {
                $table->timestamp('reverted_at')->nullable()->after('revert_reason');
            }
        });
    }

    public function down(): void
    {
        Schema::table('fees', function (Blueprint $table) {
            if (Schema::hasColumn('fees', 'reverted_at')) {
                $table->dropColumn('reverted_at');
            }
            if (Schema::hasColumn('fees', 'paid_at')) {
                $table->dropColumn('paid_at');
            }
        });
    }
};
