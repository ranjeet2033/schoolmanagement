<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\StudentLinkResolver;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentParentLinkageAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_same_name_ambiguous_renamed_user_unlinked_parent_and_two_authorized_children(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $spRoleId = DB::table('roles')->where('slug', 'student-parent')->value('id');

        $schoolId = DB::table('schools')->insertGetId([
            'name' => 'Linkage Academy', 'city' => 'Pune', 'email' => 'linkage@school.edu', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $classId = DB::table('classes')->insertGetId([
            'school_id' => $schoolId, 'name' => 'Class 6 - A', 'year' => '2026-27',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        // 1. Same-name students: ambiguous legacy mapping goes to manual review & shows empty state
        $same1 = DB::table('students')->insertGetId([
            'school_id' => $schoolId, 'class_id' => $classId, 'admission' => 'LNK-001',
            'name' => 'Aarav Sharma', 'guardian' => 'Guardian 1', 'phone' => '9000000001',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $same2 = DB::table('students')->insertGetId([
            'school_id' => $schoolId, 'class_id' => $classId, 'admission' => 'LNK-002',
            'name' => 'Aarav Sharma', 'guardian' => 'Guardian 2', 'phone' => '9000000002',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $ambiguousUser = User::create([
            'name' => 'Aarav Sharma (Student)',
            'email' => 'ambiguous@school.edu',
            'role' => 'Student / Parent',
            'role_id' => $spRoleId,
            'school_id' => $schoolId,
            'status' => 'Active',
            'password' => Hash::make('Password@1234'),
        ]);

        StudentLinkResolver::migrateLegacyLinks();

        $this->assertDatabaseMissing('student_user_links', ['user_id' => $ambiguousUser->id]);
        $this->assertDatabaseHas('student_link_reviews', [
            'user_id' => $ambiguousUser->id,
            'school_id' => $schoolId,
            'reason' => 'ambiguous_name',
            'status' => 'pending',
        ]);

        $this->actingAs($ambiguousUser);
        $this->get(route('suite.hpc'))->assertOk()->assertDontSee('LNK-001')->assertDontSee('LNK-002');
        $this->get(route('suite.certificates'))->assertOk()->assertDontSee('LNK-001')->assertDontSee('LNK-002');
        $this->get(route('suite.fees.workspace'))->assertOk()->assertDontSee('LNK-001')->assertDontSee('LNK-002');

        // 2. Renamed user with verified linkage still accesses their verified student
        $childOne = DB::table('students')->insertGetId([
            'school_id' => $schoolId, 'class_id' => $classId, 'admission' => 'LNK-101',
            'name' => 'Child One', 'guardian' => 'Parent Alpha', 'phone' => '9000000101',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $childTwo = DB::table('students')->insertGetId([
            'school_id' => $schoolId, 'class_id' => $classId, 'admission' => 'LNK-102',
            'name' => 'Child Two', 'guardian' => 'Parent Alpha', 'phone' => '9000000102',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $childThree = DB::table('students')->insertGetId([
            'school_id' => $schoolId, 'class_id' => $classId, 'admission' => 'LNK-103',
            'name' => 'Child Three', 'guardian' => 'Other Guardian', 'phone' => '9000000103',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('fees')->insert([
            ['school_id' => $schoolId, 'student_id' => $childOne, 'name' => 'Fee Child One', 'amount' => 5000, 'day' => now()->toDateString(), 'status' => 'Pending', 'created_at' => now(), 'updated_at' => now()],
            ['school_id' => $schoolId, 'student_id' => $childTwo, 'name' => 'Fee Child Two', 'amount' => 7000, 'day' => now()->toDateString(), 'status' => 'Pending', 'created_at' => now(), 'updated_at' => now()],
            ['school_id' => $schoolId, 'student_id' => $childThree, 'name' => 'Fee Child Three', 'amount' => 9000, 'day' => now()->toDateString(), 'status' => 'Pending', 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('chat_messages')->insert([
            ['school_id' => $schoolId, 'sender_name' => 'Ms. Teacher', 'recipient_name' => 'Child One', 'name' => 'Note For Child One', 'message' => 'Good work', 'created_at' => now(), 'updated_at' => now()],
            ['school_id' => $schoolId, 'sender_name' => 'Ms. Teacher', 'recipient_name' => 'Child Two', 'name' => 'Note For Child Two', 'message' => 'Bring lab coat', 'created_at' => now(), 'updated_at' => now()],
            ['school_id' => $schoolId, 'sender_name' => 'Ms. Teacher', 'recipient_name' => 'Child Three', 'name' => 'Private Note Three', 'message' => 'Secret', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $renamedUser = User::create([
            'name' => 'Completely Renamed Display Name',
            'email' => 'renamed@school.edu',
            'role' => 'Student / Parent',
            'role_id' => $spRoleId,
            'school_id' => $schoolId,
            'status' => 'Active',
            'password' => Hash::make('Password@1234'),
        ]);
        DB::table('student_user_links')->insert([
            'school_id' => $schoolId, 'user_id' => $renamedUser->id, 'student_id' => $childOne,
            'relationship' => 'student', 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($renamedUser);
        $this->get(route('suite.hpc'))->assertOk()->assertSee('Child One')->assertDontSee('Child Three');
        $this->get(route('suite.certificates'))->assertOk()->assertSee('Child One')->assertDontSee('Child Three');
        $this->get(route('erp.index', 'chat_messages'))->assertOk()->assertSee('Note For Child One')->assertDontSee('Private Note Three');

        // 3. Unlinked parent sees empty state and cannot access any student via query param
        $unlinkedParent = User::create([
            'name' => 'Unlinked Parent',
            'email' => 'unlinked@school.edu',
            'role' => 'Student / Parent',
            'role_id' => $spRoleId,
            'school_id' => $schoolId,
            'status' => 'Active',
            'password' => Hash::make('Password@1234'),
        ]);

        $this->actingAs($unlinkedParent);
        $this->get(route('suite.hpc'))->assertOk()->assertDontSee('Child One')->assertDontSee('Child Three');
        $this->get(route('suite.hpc', ['student_id' => $childOne]))->assertForbidden();
        $this->get(route('suite.certificates'))->assertOk()->assertDontSee('Child One')->assertDontSee('Child Three');
        $this->get(route('suite.certificates', ['student_id' => $childOne]))->assertForbidden();
        $this->get(route('suite.fees.workspace', ['tab' => 'due']))->assertOk()->assertDontSee('Child One')->assertDontSee('Child Three');
        $this->get(route('erp.index', 'chat_messages'))->assertOk()->assertDontSee('Note For Child One')->assertDontSee('Private Note Three');

        // 4. Parent with two authorized children sees both, can switch between them, and is blocked from Child Three
        $parentOfTwo = User::create([
            'name' => 'Parent Alpha',
            'email' => 'parent.alpha@school.edu',
            'role' => 'Student / Parent',
            'role_id' => $spRoleId,
            'school_id' => $schoolId,
            'status' => 'Active',
            'password' => Hash::make('Password@1234'),
        ]);
        DB::table('student_user_links')->insert([
            ['school_id' => $schoolId, 'user_id' => $parentOfTwo->id, 'student_id' => $childOne, 'relationship' => 'guardian', 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now()],
            ['school_id' => $schoolId, 'user_id' => $parentOfTwo->id, 'student_id' => $childTwo, 'relationship' => 'guardian', 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->actingAs($parentOfTwo);
        $this->get(route('suite.hpc', ['student_id' => $childOne]))->assertOk()->assertSee('Child One')->assertSee('Child Two')->assertDontSee('Child Three');
        $this->get(route('suite.hpc', ['student_id' => $childTwo]))->assertOk()->assertSee('Child Two')->assertDontSee('Child Three');
        $this->get(route('suite.hpc', ['student_id' => $childThree]))->assertForbidden();

        $this->get(route('suite.certificates', ['student_id' => $childTwo]))->assertOk()->assertSee('Child Two')->assertDontSee('Child Three');
        $this->get(route('suite.certificates', ['student_id' => $childThree]))->assertForbidden();

        $this->get(route('suite.fees.workspace', ['tab' => 'due']))->assertOk()->assertSee('Child One')->assertSee('Child Two')->assertDontSee('Child Three');
        $this->get(route('erp.index', 'chat_messages'))->assertOk()->assertSee('Note For Child One')->assertSee('Note For Child Two')->assertDontSee('Private Note Three');
    }
}
