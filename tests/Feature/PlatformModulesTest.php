<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PlatformModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_dashboard_and_all_sidebar_modules_render(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get(route('dashboard'))->assertOk()->assertSee('Platform Hub');
        $this->get(route('platform.profile'))->assertOk()->assertSee('Account Information');
        $this->get(route('platform.schools'))->assertOk()->assertSee('Manage Schools');
        $this->get(route('platform.plans'))->assertOk()->assertSee('Subscription Plans');
        $this->get(route('platform.plans.create'))->assertOk()->assertSee('Create Subscription Plan');
        $this->get(route('platform.addons'))->assertOk()->assertSee('Plan Add-ons');
        $this->get(route('platform.team'))->assertOk()->assertSee('Superadmin Team');
        $this->get(route('platform.billing'))->assertOk()->assertSee('Invoices');
        $this->get(route('platform.templates'))->assertOk()->assertSee('Ready Templates');
        $this->get(route('platform.settings'))->assertOk()->assertSee('Everything, in one place');
        foreach ([
            'appearance', 'display-size', 'app-branding', 'academic-wording', 'dashboard-themes',
            'general', 'registration', 'subscriptions', 'billing-tax', 'app-distribution',
            'payment-settings', 'payment-gateways', 'whatsapp-gateway', 'sms-gateways', 'roles',
        ] as $sec) {
            $this->get(route('platform.settings', ['section' => $sec]))->assertOk();
        }
        foreach ([
            'general-branding', 'app-branding', 'payments', 'subscriptions', 'dashboard-themes',
            'login-designs', 'registration-security', 'whatsapp-gateway', 'mail-smtp',
            'push-notifications', 'telegram-bot', 'comms-meta',
        ] as $tab) {
            $this->get(route('platform.settings.general', ['tab' => $tab]))->assertOk()->assertSee('Quick Guide');
        }
        $this->get(route('platform.comms'))->assertOk()->assertSee('Comms Wallet');
        $this->get(route('platform.api-docs'))->assertOk()->assertSee('API Documentation');
        $this->get(route('platform.tickets'))->assertOk()->assertSee('Support Tickets');
        $this->get(route('platform.reports.login-logs'))->assertOk()->assertSee('User Login Report');
        $this->get(route('platform.reports.schools-usage'))->assertOk()->assertSee('Schools Usage');
        $this->get(route('platform.reports.fee-collections'))->assertOk()->assertSee('Fee Collections Report');
        $this->get(route('platform.reports.income-expense'))->assertOk()->assertSee('Income');
        $this->get(route('platform.reports.attendance-trends'))->assertOk()->assertSee('Global Attendance Trends');
        $this->get(route('platform.reports.engagement-audit'))->assertOk()->assertSee('Module Engagement Audit');
        $this->get(route('platform.reports.communications'))->assertOk()->assertSee('Global Communications Report');
    }

    public function test_profile_and_password_can_be_updated(): void
    {
        $user = User::factory()->create(['password' => Hash::make('oldpassword123')]);
        $this->actingAs($user);

        $this->put(route('platform.profile.update'), [
            'name' => 'Updated Admin',
            'email' => $user->email,
        ])->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Updated Admin']);

        $this->put(route('platform.profile.password'), [
            'current_password' => 'oldpassword123',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertRedirect();
        $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));
    }

    public function test_school_lifecycle_analytics_backups_explorer_billing_and_edit(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user);

        $planId = DB::table('plans')->insertGetId([
            'name' => 'Enterprise Plan', 'slug' => 'enterprise', 'price' => 50000,
            'billing_cycle' => 'Yearly', 'student_limit' => 15000, 'storage_limit_mb' => 51200,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        // Create School
        $this->post(route('platform.schools.store'), [
            'name' => 'YUG INTERNATIONAL SCHOOL',
            'city' => 'Raipur',
            'email' => 'contact@yug.edu',
            'status' => 'Active',
            'plan_id' => $planId,
            'subdomain' => 'yug',
        ])->assertRedirect(route('platform.schools'));

        $schoolId = DB::table('schools')->where('name', 'YUG INTERNATIONAL SCHOOL')->value('id');
        $this->assertNotNull($schoolId);

        // Analytics
        $this->get(route('platform.schools.analytics', $schoolId))
            ->assertOk()
            ->assertSee('Analytics for: YUG INTERNATIONAL SCHOOL')
            ->assertSee('School Calendar');

        // Backups (Create, Download, Delete)
        $this->post(route('platform.schools.backups.create', $schoolId))->assertRedirect();
        $backup = DB::table('school_backups')->where('school_id', $schoolId)->first();
        $this->assertNotNull($backup);
        Storage::disk('local')->assertExists($backup->file_path);

        $this->get(route('platform.schools.backups.download', [$schoolId, $backup->id]))
            ->assertDownload($backup->file_name);

        $this->delete(route('platform.schools.backups.delete', [$schoolId, $backup->id]))->assertRedirect();
        $this->assertDatabaseMissing('school_backups', ['id' => $backup->id]);

        // Data Explorer
        $this->get(route('platform.schools.explorer', ['id' => $schoolId, 'table' => 'students']))
            ->assertOk()
            ->assertSee('Data Explorer: YUG INTERNATIONAL SCHOOL');

        // Billing Details + Invoice + Mark Paid
        $this->post(route('platform.schools.billing.save', $schoolId), [
            'legal_name' => 'Yug Education Trust',
            'country_code' => 'IN',
            'tax_type' => 'GSTIN',
            'tax_number' => '22AAAAA0000A1Z5',
        ])->assertRedirect();

        $this->post(route('platform.schools.invoices.create', $schoolId), [
            'description' => 'Annual Subscription',
            'amount' => 50000,
            'due_at' => now()->addDays(15)->toDateString(),
        ])->assertRedirect();

        $invoiceId = DB::table('invoices')->where('school_id', $schoolId)->value('id');
        $this->post(route('platform.schools.invoices.pay', [$schoolId, $invoiceId]))->assertRedirect();
        $this->assertDatabaseHas('invoices', ['id' => $invoiceId, 'status' => 'Paid']);

        // Edit School
        $this->get(route('platform.schools.edit', $schoolId))->assertOk()->assertSee('Mobile App Branding');
        $this->put(route('platform.schools.update', $schoolId), [
            'name' => 'YUG INTERNATIONAL SCHOOL',
            'email' => 'contact@yug.edu',
            'status' => 'Active',
            'website_template' => 'modern',
            'toggles' => ['sms_notifications' => '1'],
            'overrides' => ['students' => '1'],
            'branding' => ['app_name' => 'Yug App', 'primary' => '#16a34a'],
        ])->assertRedirect();
        $this->assertDatabaseHas('schools', ['id' => $schoolId, 'website_template' => 'modern']);

        // Impersonate, Security Reset & Terminate
        $this->post(route('platform.schools.impersonate', $schoolId))->assertRedirect();
        $this->post(route('platform.impersonate.exit'))->assertRedirect();
        $this->post(route('platform.schools.security-reset', $schoolId))->assertRedirect();
        $this->post(route('platform.schools.terminate', $schoolId))->assertRedirect();
        $this->assertDatabaseHas('schools', ['id' => $schoolId, 'status' => 'Suspended']);
    }

    public function test_plans_addons_team_settings_comms_and_tickets_crud(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post(route('platform.plans.save'), [
            'name' => 'Growth', 'price' => 5000, 'billing_cycle' => 'Yearly',
            'student_limit' => 2500, 'storage_limit_mb' => 10240,
        ])->assertRedirect();
        $this->assertDatabaseHas('plans', ['name' => 'Growth']);

        $this->post(route('platform.addons.save'), [
            'name' => 'SMS Pack', 'category' => 'Comms', 'price' => 1200, 'billing_cycle' => 'One-time',
        ])->assertRedirect();
        $this->assertDatabaseHas('plan_addons', ['name' => 'SMS Pack']);

        $this->post(route('platform.team.save'), [
            'name' => 'Support Agent', 'email' => 'support@erp.test', 'role' => 'Support Manager', 'password' => 'password123',
        ])->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'support@erp.test']);

        $this->post(route('platform.settings.save'), ['platform_name' => 'CampusGrid Pro'])->assertRedirect();
        $this->assertDatabaseHas('platform_settings', ['key' => 'platform_name', 'value' => 'CampusGrid Pro']);

        $this->post(route('platform.comms.topup'), [
            'channel' => 'SMS', 'credits' => 5000, 'amount' => 750, 'description' => 'Topup',
        ])->assertRedirect();
        $this->assertDatabaseHas('comms_transactions', ['credits' => 5000]);

        $this->post(route('platform.tickets.save'), [
            'subject' => 'SSL Setup', 'message' => 'Need help with CNAME', 'priority' => 'High',
        ])->assertRedirect();
        $ticketId = DB::table('support_tickets')->value('id');
        $this->post(route('platform.tickets.reply', $ticketId), [
            'status' => 'Resolved', 'reply' => 'Configured SSL certificate.',
        ])->assertRedirect();
        $this->assertDatabaseHas('support_tickets', ['id' => $ticketId, 'status' => 'Resolved']);
    }
}
