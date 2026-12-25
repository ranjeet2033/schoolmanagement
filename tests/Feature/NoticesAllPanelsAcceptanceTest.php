<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NoticesAllPanelsAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $noticeB;

    private User $superAdmin;
    private User $branchAdmin;
    private User $schoolAdmin;
    private User $teacher;
    private User $accountant;
    private User $studentUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolA = DB::table('schools')->insertGetId([
            'name' => 'Alpha School', 'city' => 'Pune', 'email' => 'a@not.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta School', 'city' => 'Delhi', 'email' => 'b@not.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->noticeB = DB::table('notices')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Beta Holiday Notice',
            'body' => 'School closed.', 'day' => now()->toDateString(),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $roleId = fn (string $slug) => DB::table('roles')->where('slug', $slug)->value('id');

        $this->superAdmin = User::create([
            'name' => 'Super Admin', 'email' => 'sa@not.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Super Admin', 'role_id' => $roleId('super-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->branchAdmin = User::create([
            'name' => 'Branch Admin', 'email' => 'ba@not.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Branch Admin', 'role_id' => $roleId('branch-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->schoolAdmin = User::create([
            'name' => 'School Admin', 'email' => 'sca@not.test', 'password' => Hash::make('Password@1234'),
            'role' => 'School Admin', 'role_id' => $roleId('school-admin'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->teacher = User::create([
            'name' => 'Amit Sharma (Teacher)', 'email' => 't@not.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Teacher', 'role_id' => $roleId('teacher'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->accountant = User::create([
            'name' => 'Accountant', 'email' => 'acc@not.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Accountant', 'role_id' => $roleId('accountant'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->studentUser = User::create([
            'name' => 'Riya Sen', 'email' => 'stu@not.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Student / Parent', 'role_id' => $roleId('student-parent'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
    }

    public function test_teacher_panel_notices_crud_filters_export_and_isolation(): void
    {
        $this->actingAs($this->teacher);

        $this->get(route('erp.index', 'notices'))
            ->assertOk()
            ->assertSee('TOTAL NOTICES')
            ->assertSee('Dashboard')
            ->assertDontSee('Beta Holiday Notice');

        // Create published notice (tampered school_id forced to schoolA)
        $this->post(route('erp.create', 'notices'), [
            'school_id' => $this->schoolB,
            'name' => 'Science Fair Announcement',
            'body' => 'Submit models by Friday.',
            'day' => now()->toDateString(),
        ])->assertRedirect(route('erp.index', 'notices'))
            ->assertSessionHasNoErrors();

        $notice = DB::table('notices')->where('name', 'Science Fair Announcement')->first();
        $this->assertNotNull($notice);
        $this->assertSame($this->schoolA, (int) $notice->school_id);

        // Create scheduled future notice
        DB::table('notices')->insert([
            'school_id' => $this->schoolA, 'name' => 'Upcoming Sports Day',
            'body' => 'Practice starts next week.', 'day' => now()->addDays(10)->toDateString(),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        // Filters work
        $this->get(route('erp.index', ['module' => 'notices', 'time_filter' => 'published']))
            ->assertOk()
            ->assertSee('Science Fair Announcement')
            ->assertSee('Published')
            ->assertDontSee('Upcoming Sports Day');

        $this->get(route('erp.index', ['module' => 'notices', 'time_filter' => 'scheduled']))
            ->assertOk()
            ->assertSee('Upcoming Sports Day')
            ->assertSee('Scheduled')
            ->assertDontSee('Science Fair Announcement');

        // Edit & Update
        $this->get(route('erp.index', ['module' => 'notices', 'edit' => $notice->id]))->assertOk();
        $this->put(route('erp.update', ['notices', $notice->id]), [
            'name' => 'Science Fair Updated',
            'body' => 'Updated submission date.',
            'day' => now()->toDateString(),
        ])->assertRedirect(route('erp.index', 'notices'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('notices', ['id' => $notice->id, 'name' => 'Science Fair Updated']);

        // Export CSV
        $csv = $this->get(route('erp.export', 'notices'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Science Fair Updated', $csv);
        $this->assertStringNotContainsString('Beta Holiday Notice', $csv);

        // Cross-school blocked
        $this->get(route('erp.index', ['module' => 'notices', 'edit' => $this->noticeB]))->assertForbidden();
        $this->put(route('erp.update', ['notices', $this->noticeB]), [
            'name' => 'Hacked', 'body' => 'Hack', 'day' => now()->toDateString(),
        ])->assertForbidden();
        $this->delete(route('erp.delete', ['notices', $this->noticeB]))->assertForbidden();

        // Delete own record
        $this->delete(route('erp.delete', ['notices', $notice->id]))
            ->assertRedirect(route('erp.index', 'notices'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('notices', ['id' => $notice->id]);
    }

    public function test_all_other_panels_on_notices_work_or_enforce_read_only_and_blocking(): void
    {
        $notA = DB::table('notices')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Alpha Assembly Notice',
            'body' => 'Morning assembly at 8 AM.', 'day' => now()->toDateString(),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->schoolAdmin)->get(route('erp.index', 'notices'))->assertOk()->assertSee('Alpha Assembly Notice')->assertDontSee('Beta Holiday Notice');
        $this->actingAs($this->superAdmin)->get(route('erp.index', 'notices'))->assertOk()->assertSee('Beta Holiday Notice');
        $this->actingAs($this->superAdmin)->get(route('erp.index', ['module' => 'notices', 'school' => $this->schoolA]))->assertOk()->assertDontSee('Beta Holiday Notice');
        $this->actingAs($this->branchAdmin)->get(route('erp.index', 'notices'))->assertOk()->assertSee('Beta Holiday Notice');

        // Student / Parent: read-only, scoped to schoolA
        $this->actingAs($this->studentUser);
        $this->get(route('erp.index', 'notices'))
            ->assertOk()
            ->assertSee('Alpha Assembly Notice')
            ->assertDontSee('Beta Holiday Notice');
        $this->get(route('erp.index', ['module' => 'notices', 'edit' => $notA]))->assertForbidden();
        $this->post(route('erp.create', 'notices'), [
            'name' => 'Illegal', 'body' => 'Test', 'day' => now()->toDateString(),
        ])->assertForbidden();
        $this->delete(route('erp.delete', ['notices', $notA]))->assertForbidden();

        // Accountant: completely blocked
        $this->actingAs($this->accountant);
        $this->get(route('erp.index', 'notices'))->assertForbidden();
        $this->get(route('erp.export', 'notices'))->assertForbidden();
        $this->post(route('erp.create', 'notices'), [
            'name' => 'Illegal', 'body' => 'Test', 'day' => now()->toDateString(),
        ])->assertForbidden();
    }
}
