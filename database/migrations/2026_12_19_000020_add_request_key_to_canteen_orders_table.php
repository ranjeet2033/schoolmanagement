<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('canteen_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('canteen_orders', 'request_key')) {
                $table->string('request_key', 100)->nullable()->unique()->after('payment_mode');
            }
        });
    }

    public function down(): void
    {
        Schema::table('canteen_orders', function (Blueprint $table) {
            if (Schema::hasColumn('canteen_orders', 'request_key')) {
                $table->dropUnique(['request_key']);
                $table->dropColumn('request_key');
            }
        });
    }
};
