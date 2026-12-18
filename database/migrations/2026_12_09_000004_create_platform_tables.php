<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('Super Admin')->after('password');
            $table->unsignedBigInteger('school_id')->nullable()->after('role');
            $table->string('status')->default('Active')->after('school_id');
            $table->timestamp('last_login_at')->nullable()->after('status');
        });

        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->decimal('price', 12, 2)->default(0);
            $table->string('billing_cycle')->default('Yearly');
            $table->unsignedInteger('student_limit')->default(500);
            $table->unsignedInteger('storage_limit_mb')->default(2048);
            $table->text('features')->nullable();
            $table->string('badge_color')->default('blue');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('plan_addons', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category')->default('Features');
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->string('billing_cycle')->default('Monthly');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('schools', function (Blueprint $table) {
            $table->unsignedBigInteger('plan_id')->nullable()->after('status');
            $table->string('subdomain')->nullable()->after('plan_id');
            $table->string('custom_domain')->nullable()->after('subdomain');
            $table->date('subscription_ends_at')->nullable()->after('custom_domain');
            $table->longText('billing_details')->nullable()->after('subscription_ends_at');
            $table->longText('feature_toggles')->nullable()->after('billing_details');
            $table->longText('module_overrides')->nullable()->after('feature_toggles');
            $table->longText('branding')->nullable()->after('module_overrides');
            $table->string('website_template')->default('classic')->after('branding');
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->unsignedBigInteger('plan_id')->nullable();
            $table->string('invoice_number')->unique();
            $table->string('description');
            $table->decimal('amount', 12, 2);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->string('status')->default('Pending');
            $table->date('issued_at');
            $table->date('due_at');
            $table->timestamp('paid_at')->nullable();
            $table->string('payment_method')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('school_backups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('file_name');
            $table->string('file_path');
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('storage_type')->default('local');
            $table->string('created_by')->default('System');
            $table->timestamps();
        });

        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
            $table->string('subject');
            $table->text('message');
            $table->string('priority')->default('Medium');
            $table->string('status')->default('Open');
            $table->string('assigned_to')->nullable();
            $table->text('reply')->nullable();
            $table->timestamps();
        });

        Schema::create('platform_settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->string('group')->default('general');
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('comms_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
            $table->string('channel')->default('SMS');
            $table->string('type')->default('Credit');
            $table->decimal('amount', 12, 2)->default(0);
            $table->integer('credits')->default(0);
            $table->string('description');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comms_transactions');
        Schema::dropIfExists('platform_settings');
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('school_backups');
        Schema::dropIfExists('invoices');

        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn([
                'plan_id', 'subdomain', 'custom_domain', 'subscription_ends_at',
                'billing_details', 'feature_toggles', 'module_overrides',
                'branding', 'website_template',
            ]);
        });

        Schema::dropIfExists('plan_addons');
        Schema::dropIfExists('plans');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'school_id', 'status', 'last_login_at']);
        });
    }
};
