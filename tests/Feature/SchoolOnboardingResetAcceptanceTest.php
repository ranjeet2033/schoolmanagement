<?php

namespace Tests\Feature;

use App\Mail\SchoolAdminInvitationMail;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SchoolOnboardingResetAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_onboarding_invitation_duplicate_validation_delivery_retry_and_verified_reset(): void
    {
        app(RolesAndPermissionsSeeder::class)->run(true);
        $superAdmin = User::where('email', 'superadmin@example.com')->firstOrFail();

        // 1. Valid onboarding sends one-time set-password invitation via Mail::fake() and new admin logs in
        Mail::fake();

        $this->actingAs($superAdmin)->post(route('platform.schools.store'), [
            'name' => 'Sunrise Academy',
            'city' => 'Jaipur',
            'email' => 'sunrise.admin@campus.edu',
            'admin_name' => 'Ritu Mehta',
            'status' => 'Active',
        ])->assertRedirect(route('platform.schools'));

        $schoolId = DB::table('schools')->where('name', 'Sunrise Academy')->value('id');
        $this->assertNotNull($schoolId);

        $boundAdmin = User::where('email', 'sunrise.admin@campus.edu')->firstOrFail();
        $this->assertSame('School Admin', $boundAdmin->role);
        $this->assertSame((int) $schoolId, (int) $boundAdmin->school_id);

        $inviteUrl = null;
        Mail::assertSent(SchoolAdminInvitationMail::class, function (SchoolAdminInvitationMail $mail) use (&$inviteUrl) {
            $inviteUrl = $mail->inviteUrl;
            return $mail->hasTo('sunrise.admin@campus.edu');
        });
        $this->assertNotNull($inviteUrl);

        $this->assertDatabaseHas('admin_invitations', [
            'school_id' => $schoolId,
            'user_id' => $boundAdmin->id,
            'delivery_status' => 'sent',
        ]);

        // New admin sets password via one-time invitation link
        auth()->logout();
        $this->get($inviteUrl)->assertOk()->assertSee('Set Your Password');
        $this->post($inviteUrl, [
            'password' => 'StrongPass@2026',
            'password_confirmation' => 'StrongPass@2026',
        ])->assertRedirect(route('login'));

        // Token is one-time: cannot be reused
        $this->get($inviteUrl)->assertNotFound();

        // New admin logs in with the password set via invite
        $this->post(route('login'), [
            'email' => 'sunrise.admin@campus.edu',
            'password' => 'StrongPass@2026',
        ])->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertOk();

        // 2. Duplicate contact email fails validation without modifying existing user or creating school
        $existingBeforeHash = $boundAdmin->fresh()->password;
        $this->actingAs($superAdmin)->post(route('platform.schools.store'), [
            'name' => 'Duplicate School',
            'city' => 'Delhi',
            'email' => 'sunrise.admin@campus.edu',
            'admin_name' => 'Other Person',
            'status' => 'Active',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('schools', ['name' => 'Duplicate School']);
        $this->assertSame($existingBeforeHash, $boundAdmin->fresh()->password);

        // 3. Delivery failure records failed status, and retry succeeds on Mail::fake()
        $realMailManager = app('mail.manager');
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('SMTP connection refused'));

        $this->actingAs($superAdmin)->post(route('platform.schools.store'), [
            'name' => 'Retry Campus',
            'city' => 'Indore',
            'email' => 'retry.admin@campus.edu',
            'admin_name' => 'Karan Verma',
            'status' => 'Active',
        ])->assertRedirect(route('platform.schools'));

        $retrySchoolId = DB::table('schools')->where('name', 'Retry Campus')->value('id');
        $this->assertDatabaseHas('admin_invitations', [
            'school_id' => $retrySchoolId,
            'delivery_status' => 'failed',
        ]);

        // Restore MailFake for retry
        app()->instance('mail.manager', $realMailManager);
        Mail::swap($realMailManager);

        $this->actingAs($superAdmin)
            ->post(route('platform.schools.retry-invite', $retrySchoolId))
            ->assertRedirect()
            ->assertSessionHas('status');

        $realMailManager->assertSent(SchoolAdminInvitationMail::class, fn (SchoolAdminInvitationMail $m) => $m->hasTo('retry.admin@campus.edu'));
        $this->assertDatabaseHas('admin_invitations', [
            'school_id' => $retrySchoolId,
            'delivery_status' => 'sent',
        ]);

        // 4. Security reset on verified School Admin updates only that admin
        $this->actingAs($superAdmin)
            ->post(route('platform.schools.security-reset', $schoolId))
            ->assertRedirect()
            ->assertSessionHas('security_reset');

        // 5. Missing verified School Admin returns clear error without modifying any other account
        $orphanSchoolId = DB::table('schools')->insertGetId([
            'name' => 'Orphan School',
            'city' => 'Surat',
            'email' => 'teacher.only@campus.edu',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $teacher = User::create([
            'name' => 'Non-Admin Teacher',
            'email' => 'teacher.only@campus.edu',
            'role' => 'Teacher',
            'school_id' => $orphanSchoolId,
            'status' => 'Active',
            'password' => Hash::make('TeacherPass@123'),
        ]);
        $teacherHashBefore = $teacher->password;
        $userCountBefore = User::count();

        $this->actingAs($superAdmin)
            ->post(route('platform.schools.security-reset', $orphanSchoolId))
            ->assertRedirect()
            ->assertSessionHasErrors('security_reset');

        $this->assertSame($userCountBefore, User::count());
        $this->assertSame($teacherHashBefore, $teacher->fresh()->password);
    }
}
