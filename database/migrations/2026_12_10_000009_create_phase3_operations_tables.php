<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('accounts_ledger', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->string('entry_type')->default('Expense'); // Income | Expense
            $t->string('category');
            $t->string('name'); // description
            $t->decimal('amount', 12, 2);
            $t->date('entry_date');
            $t->string('payment_mode')->default('Bank Transfer');
            $t->timestamps();
        });

        Schema::create('payrolls', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $t->string('name'); // pay month e.g. 2026-12
            $t->decimal('basic_salary', 12, 2);
            $t->decimal('allowances', 12, 2)->default(0);
            $t->decimal('deductions', 12, 2)->default(0);
            $t->decimal('net_salary', 12, 2);
            $t->string('status')->default('Pending'); // Pending | Paid
            $t->timestamps();
        });

        Schema::create('late_fine_rules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->string('name'); // rule name
            $t->unsignedInteger('grace_days')->default(5);
            $t->decimal('fine_per_day', 10, 2)->default(20);
            $t->decimal('max_fine', 10, 2)->default(500);
            $t->string('status')->default('Active');
            $t->timestamps();
        });

        Schema::create('hostels', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->string('name'); // hostel + room no
            $t->string('room_type')->default('Dormitory');
            $t->unsignedInteger('capacity')->default(4);
            $t->unsignedInteger('occupied')->default(0);
            $t->decimal('monthly_fee', 10, 2)->default(0);
            $t->string('warden')->nullable();
            $t->timestamps();
        });

        Schema::create('inventory_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->string('name');
            $t->string('category');
            $t->unsignedInteger('quantity')->default(0);
            $t->unsignedInteger('reorder_level')->default(10);
            $t->decimal('unit_cost', 10, 2)->default(0);
            $t->string('supplier')->nullable();
            $t->timestamps();
        });

        Schema::create('assets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->string('name');
            $t->string('asset_code');
            $t->string('category')->default('IT & Electronics');
            $t->string('location')->nullable();
            $t->decimal('purchase_value', 12, 2)->default(0);
            $t->string('status')->default('In Use');
            $t->timestamps();
        });

        Schema::create('front_office', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->string('entry_type')->default('Visitor'); // Visitor | Gate Pass | Postal
            $t->string('name'); // person name
            $t->string('phone')->nullable();
            $t->string('purpose');
            $t->date('visit_date');
            $t->string('status')->default('Approved');
            $t->timestamps();
        });

        Schema::create('canteen_wallets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $t->decimal('balance', 10, 2)->default(0);
            $t->decimal('daily_limit', 10, 2)->default(200);
            $t->string('status')->default('Active');
            $t->timestamps();
        });

        Schema::create('canteen_orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
            $t->string('items_summary');
            $t->decimal('total_amount', 10, 2);
            $t->string('payment_mode')->default('Campus Wallet');
            $t->timestamps();
        });

        Schema::create('labs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->string('name');
            $t->string('lab_type')->default('Science Lab');
            $t->string('in_charge');
            $t->unsignedInteger('benches')->default(30);
            $t->text('safety_rules')->nullable();
            $t->string('status')->default('Operational');
            $t->timestamps();
        });

        Schema::create('rooms', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->string('name'); // room number / name
            $t->string('room_type')->default('Classroom');
            $t->unsignedInteger('capacity')->default(40);
            $t->string('floor')->default('Ground Floor');
            $t->string('status')->default('Available'); // Available | Occupied | Maintenance
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['rooms', 'labs', 'canteen_orders', 'canteen_wallets', 'front_office', 'assets', 'inventory_items', 'hostels', 'late_fine_rules', 'payrolls', 'accounts_ledger'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
