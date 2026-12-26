<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReadOnlyButtonsAndOptionalPickersAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolId;
    private int $classId;
    private int $studentId;
    private User $superAdmin;
    private User $schoolAdmin;
    private User $studentParent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolId = DB::table('schools')->insertGetId([
            'name' => 'Alpha School', 'city' => 'Delhi', 'email' => 'alpha@ro.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->classId = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolId, 'name' => 'Alpha Class 10', 'year' => '2026-27',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->studentId = DB::table('students')->insertGetId([
            'school_id' => $this->schoolId, 'class_id' => $this->classId, 'name' => 'Riya Sen',
            'admission' => 'RO-101', 'guardian' => 'Amit Sen', 'phone' => '9000000901',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $superRoleId = DB::table('roles')->where('slug', 'super-admin')->value('id');
        $adminRoleId = DB::table('roles')->where('slug', 'school-admin')->value('id');
        $spRoleId = DB::table('roles')->where('slug', 'student-parent')->value('id');

        $this->superAdmin = User::create([
            'name' => 'Super Owner', 'email' => 'super@ro.test', 'password' => Hash::make('password123'),
            'role' => 'Super Admin', 'role_id' => $superRoleId, 'school_id' => null, 'status' => 'Active',
        ]);
        $this->schoolAdmin = User::create([
            'name' => 'Admin Alpha', 'email' => 'admin@ro.test', 'password' => Hash::make('password123'),
            'role' => 'School Admin', 'role_id' => $adminRoleId, 'school_id' => $this->schoolId, 'status' => 'Active',
        ]);
        $this->studentParent = User::create([
            'name' => 'Amit Sen', 'email' => 'parent@ro.test', 'password' => Hash::make('password123'),
            'role' => 'Student / Parent', 'role_id' => $spRoleId, 'school_id' => $this->schoolId, 'status' => 'Active',
        ]);
        DB::table('student_user_links')->insert([
            'user_id' => $this->studentParent->id, 'student_id' => $this->studentId, 'school_id' => $this->schoolId,
            'relationship' => 'Parent', 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_student_parent_sees_allowed_read_views_without_blocked_write_shortcuts(): void
    {
        $examId = DB::table('online_exams')->insertGetId([
            'school_id' => $this->schoolId, 'class_id' => $this->classId, 'name' => 'Science CBT',
            'question_type' => 'MCQ', 'duration_minutes' => 30, 'maximum' => 50,
            'exam_date' => now()->toDateString(), 'status' => 'Published', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $courseId = DB::table('online_courses')->insertGetId([
            'school_id' => $this->schoolId, 'class_id' => $this->classId, 'name' => 'Physics LMS',
            'instructor' => 'Dr. Rao', 'price' => 0, 'status' => 'Published', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $bookId = DB::table('library')->insertGetId([
            'school_id' => $this->schoolId, 'name' => 'Chemistry Vol 1', 'author' => 'Author A', 'copies' => 3,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('library_issues')->insert([
            'library_id' => $bookId, 'student_id' => $this->studentId,
            'issued_at' => now()->toDateString(), 'due_at' => now()->addWeek()->toDateString(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $routeId = DB::table('transport')->insertGetId([
            'school_id' => $this->schoolId, 'name' => 'Route 1', 'vehicle' => 'DL-01', 'driver' => 'Raju',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('transport_boardings')->insert([
            'transport_id' => $routeId, 'student_id' => $this->studentId,
            'boarding_date' => now()->toDateString(), 'direction' => 'Pickup', 'status' => 'Boarded',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->studentParent);

        // Online exams list: Attempt visible, Questions/Add/Edit/Delete absent
        $this->get(route('erp.index', 'online_exams'))
            ->assertOk()
            ->assertSee('Science CBT')
            ->assertSee(route('suite.exams.attempt', $examId))
            ->assertDontSee(route('suite.exams.questions', $examId))
            ->assertDontSee('Add record')
            ->assertDontSee('>Edit<', false)
            ->assertDontSee('>Delete<', false);

        // Online courses list & course manage: Lessons visible, Add Lesson form absent
        $this->get(route('erp.index', 'online_courses'))
            ->assertOk()
            ->assertSee('Physics LMS')
            ->assertDontSee('Add record');

        $this->get(route('suite.courses.manage', $courseId))
            ->assertOk()
            ->assertSee('Physics LMS')
            ->assertDontSee('Add Lesson');

        // Library issues & Transport boarding: read-only table visible, write forms/buttons absent
        $this->get(route('suite.library-issues'))
            ->assertOk()
            ->assertSee('Chemistry Vol 1')
            ->assertDontSee('Issue Book')
            ->assertDontSee(route('suite.library-issues.return', 1));

        $this->get(route('suite.transport-boarding'))
            ->assertOk()
            ->assertSee('Route 1')
            ->assertDontSee('Record Boarding');

        // Navigator: no Collect Fees, no Promotions, no quick-add '+' links
        $this->get(route('suite.navigator'))
            ->assertOk()
            ->assertDontSee('Collect Fees')
            ->assertDontSee(route('suite.promotions'))
            ->assertDontSee('<a class="nav-quick-add"', false);
    }

    public function test_lms_class_and_kb_school_optional_pickers_round_trip_blank_and_selected(): void
    {
        // 1. LMS online_courses optional class_id (?@classes)
        $this->actingAs($this->schoolAdmin);

        $this->get(route('erp.index', ['module' => 'online_courses', 'new' => 1]))
            ->assertOk()
            ->assertSee('<select name="class_id"', false)
            ->assertSee('Alpha Class 10');

        // Blank optional class
        $this->post(route('erp.create', 'online_courses'), [
            'school_id' => $this->schoolId,
            'class_id' => '',
            'name' => 'General Course No Class',
            'instructor' => 'Dr. One',
            'price' => 0,
            'status' => 'Published',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $blankCourseId = DB::table('online_courses')->where('name', 'General Course No Class')->value('id');
        $this->assertNull(DB::table('online_courses')->where('id', $blankCourseId)->value('class_id'));

        // Selected optional class
        $this->post(route('erp.create', 'online_courses'), [
            'school_id' => $this->schoolId,
            'class_id' => $this->classId,
            'name' => 'Class 10 Physics',
            'instructor' => 'Dr. Two',
            'price' => 100,
            'status' => 'Published',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $selectedCourseId = DB::table('online_courses')->where('name', 'Class 10 Physics')->value('id');
        $this->assertSame($this->classId, (int) DB::table('online_courses')->where('id', $selectedCourseId)->value('class_id'));

        $this->get(route('erp.index', 'online_courses'))
            ->assertOk()
            ->assertSee('General Course No Class')
            ->assertSee('Class 10 Physics')
            ->assertSee('Alpha Class 10');

        $exportCourses = $this->get(route('erp.export', 'online_courses'))->assertOk();
        $csvCourses = $exportCourses->streamedContent();
        $this->assertStringContainsString('General Course No Class', $csvCourses);
        $this->assertStringContainsString('Alpha Class 10', $csvCourses);

        $this->get(route('erp.index', ['module' => 'online_courses', 'edit' => $selectedCourseId]))
            ->assertOk()
            ->assertSee('<select name="class_id"', false);

        // 2. KB kb_articles optional school_id (?@schools)
        $this->actingAs($this->superAdmin);

        $this->get(route('erp.index', ['module' => 'kb_articles', 'new' => 1]))
            ->assertOk()
            ->assertSee('<select name="school_id"', false)
            ->assertSee('Alpha School');

        // Blank optional school
        $this->post(route('erp.create', 'kb_articles'), [
            'school_id' => '',
            'category' => 'General',
            'name' => 'Global FAQ',
            'answer' => 'Applies to all schools.',
            'status' => 'Published',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $blankKbId = DB::table('kb_articles')->where('name', 'Global FAQ')->value('id');
        $this->assertNull(DB::table('kb_articles')->where('id', $blankKbId)->value('school_id'));

        // Selected optional school
        $this->post(route('erp.create', 'kb_articles'), [
            'school_id' => $this->schoolId,
            'category' => 'Admissions',
            'name' => 'Alpha FAQ',
            'answer' => 'Alpha specific.',
            'status' => 'Published',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $selectedKbId = DB::table('kb_articles')->where('name', 'Alpha FAQ')->value('id');
        $this->assertSame($this->schoolId, (int) DB::table('kb_articles')->where('id', $selectedKbId)->value('school_id'));

        $this->get(route('erp.index', 'kb_articles'))
            ->assertOk()
            ->assertSee('Global FAQ')
            ->assertSee('Alpha FAQ')
            ->assertSee('Alpha School');

        $exportKb = $this->get(route('erp.export', 'kb_articles'))->assertOk();
        $csvKb = $exportKb->streamedContent();
        $this->assertStringContainsString('Global FAQ', $csvKb);
        $this->assertStringContainsString('Alpha School', $csvKb);

        $this->put(route('erp.update', ['kb_articles', $selectedKbId]), [
            'school_id' => '',
            'category' => 'Admissions',
            'name' => 'Alpha FAQ',
            'answer' => 'Alpha specific.',
            'status' => 'Published',
        ])->assertSessionHasErrors('school_id');
        $this->assertDatabaseHas('kb_articles', ['id' => $selectedKbId, 'school_id' => $this->schoolId]);

        $this->actingAs($this->schoolAdmin)
            ->get(route('erp.index', ['module' => 'kb_articles', 'edit' => $blankKbId]))
            ->assertForbidden();
        $this->delete(route('erp.delete', ['kb_articles', $blankKbId]))->assertForbidden();
        $this->assertDatabaseHas('kb_articles', ['id' => $blankKbId, 'school_id' => null]);
    }
}

