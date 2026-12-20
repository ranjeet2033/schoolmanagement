<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('fee_discounts')) {
            Schema::create('fee_discounts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->string('name');
                $table->string('code', 60);
                $table->string('discount_type', 20)->default('Fixed'); // Fixed | Percentage
                $table->decimal('value', 12, 2);
                $table->string('status', 20)->default('Active');
                $table->timestamps();
            });
        }

        Schema::table('fees', function (Blueprint $table) {
            if (!Schema::hasColumn('fees', 'discount_id')) {
                $table->unsignedBigInteger('discount_id')->nullable()->after('amount');
            }
            if (!Schema::hasColumn('fees', 'discount_code')) {
                $table->string('discount_code', 60)->nullable()->after('discount_id');
            }
            if (!Schema::hasColumn('fees', 'discount_amount')) {
                $table->decimal('discount_amount', 12, 2)->default(0)->after('discount_code');
            }
            if (!Schema::hasColumn('fees', 'net_amount')) {
                $table->decimal('net_amount', 12, 2)->nullable()->after('discount_amount');
            }
            if (!Schema::hasColumn('fees', 'paid_amount')) {
                $table->decimal('paid_amount', 12, 2)->nullable()->after('net_amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('fees', function (Blueprint $table) {
            foreach (['paid_amount', 'net_amount', 'discount_amount', 'discount_code', 'discount_id'] as $col) {
                if (Schema::hasColumn('fees', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
        Schema::dropIfExists('fee_discounts');
    }
};
