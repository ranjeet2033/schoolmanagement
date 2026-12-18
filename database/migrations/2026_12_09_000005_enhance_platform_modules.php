<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->string('billing_model')->default('Flat')->after('slug');
            $table->decimal('monthly_price', 12, 2)->default(0)->after('price');
            $table->decimal('yearly_price', 12, 2)->default(0)->after('monthly_price');
            $table->unsignedInteger('trial_days')->default(0)->after('storage_limit_mb');
            $table->boolean('is_public')->default(true)->after('is_active');
            $table->boolean('is_trial')->default(false)->after('is_public');
            $table->boolean('is_popular')->default(false)->after('is_trial');
            $table->boolean('allow_overage')->default(false)->after('is_popular');
            $table->text('description')->nullable()->after('allow_overage');
            $table->longText('module_permissions')->nullable()->after('features');
            $table->longText('included_addons')->nullable()->after('module_permissions');
        });

        Schema::table('plan_addons', function (Blueprint $table) {
            $table->string('grants_module')->nullable()->after('category');
            $table->decimal('monthly_price', 12, 2)->default(0)->after('price');
            $table->decimal('yearly_price', 12, 2)->default(0)->after('monthly_price');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->decimal('paid_amount', 12, 2)->default(0)->after('total_amount');
        });

        Schema::create('login_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
            $table->string('user_name');
            $table->string('user_email');
            $table->string('role')->default('SCHOOL ADMIN');
            $table->string('ip_address', 64)->default('127.0.0.1');
            $table->string('location')->nullable();
            $table->string('device')->default('Chrome on Windows');
            $table->timestamp('created_at')->index();
        });

        Schema::create('comms_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
            $table->string('channel')->default('MAIL');
            $table->string('recipient');
            $table->string('status')->default('Sent');
            $table->string('subject')->nullable();
            $table->timestamp('created_at')->index();
        });

        Schema::create('ready_templates', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category');
            $table->string('accent_color')->default('#0ea5e9');
            $table->boolean('is_locked')->default(true);
            $table->string('preview_text')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ready_templates');
        Schema::dropIfExists('comms_logs');
        Schema::dropIfExists('login_logs');

        Schema::table('invoices', fn (Blueprint $t) => $t->dropColumn('paid_amount'));
        Schema::table('plan_addons', fn (Blueprint $t) => $t->dropColumn(['grants_module', 'monthly_price', 'yearly_price']));
        Schema::table('plans', fn (Blueprint $t) => $t->dropColumn([
            'billing_model', 'monthly_price', 'yearly_price', 'trial_days',
            'is_public', 'is_trial', 'is_popular', 'allow_overage',
            'description', 'module_permissions', 'included_addons',
        ]));
    }
};
