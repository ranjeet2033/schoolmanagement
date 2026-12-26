<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OnlineExamAccessAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_online_exam_authoring_learner_isolation_answer_key_stripping_and_scoring(): void
    {
        app(RolesAndPermissionsSeeder::class)->run(true);

        $schoolId = DB::table('schools')->insertGetId([
            'name' => 'CBT Academy', 'city' => 'Pune', 'email' => 'cbt@school.edu', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $class6 = DB::table('classes')->insertGetId([
            'school_id' => $schoolId, 'name' => 'Class 6', 'year' => '2026-27',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $class8 = DB::table('classes')->insertGetId([
            'school_id' => $schoolId, 'name' => 'Class 8', 'year' => '2026-27',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $eligibleStudentId = DB::table('students')->insertGetId([
            'school_id' => $schoolId, 'class_id' => $class6, 'admission' => 'CBT-101',
            'name' => 'Eligible Learner', 'guardian' => 'Parent One', 'phone' => '9000000011',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $peerStudentId = DB::table('students')->insertGetId([
            'school_id' => $schoolId, 'class_id' => $class6, 'admission' => 'CBT-102',
            'name' => 'Peer Student', 'guardian' => 'Parent Two', 'phone' => '9000000012',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $otherClassStudentId = DB::table('students')->insertGetId([
            'school_id' => $schoolId, 'class_id' => $class8, 'admission' => 'CBT-201',
            'name' => 'Wrong Class Learner', 'guardian' => 'Parent Three', 'phone' => '9000000013',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $examId = DB::table('online_exams')->insertGetId([
            'school_id' => $schoolId,
            'class_id' => $class6,
            'name' => 'Science Mid-Term CBT',
            'exam_date' => now()->toDateString(),
            'duration_minutes' => 45,
            'maximum' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $teacher = User::where('email', 'teacher@example.com')->firstOrFail();
        $teacher->update(['school_id' => $schoolId]);

        $spRoleId = DB::table('roles')->where('slug', 'student-parent')->value('id');
        $eligibleUser = User::create([
            'name' => 'Eligible Learner',
            'email' => 'eligible@school.edu',
            'role' => 'Student / Parent',
            'role_id' => $spRoleId,
            'school_id' => $schoolId,
            'status' => 'Active',
            'password' => Hash::make('Password@1234'),
        ]);
        DB::table('student_user_links')->insert([
            'school_id' => $schoolId, 'user_id' => $eligibleUser->id, 'student_id' => $eligibleStudentId,
            'relationship' => 'student', 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $wrongClassUser = User::create([
            'name' => 'Wrong Class Learner',
            'email' => 'wrongclass@school.edu',
            'role' => 'Student / Parent',
            'role_id' => $spRoleId,
            'school_id' => $schoolId,
            'status' => 'Active',
            'password' => Hash::make('Password@1234'),
        ]);
        DB::table('student_user_links')->insert([
            'school_id' => $schoolId, 'user_id' => $wrongClassUser->id, 'student_id' => $otherClassStudentId,
            'relationship' => 'student', 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        // 1. Staff authoring passes for Teacher
        $this->actingAs($teacher);
        $this->get(route('suite.exams.questions', $examId))->assertOk();
        $this->post(route('suite.exams.question.add', $examId), [
            'question' => 'What is H2O?',
            'option_a' => 'Oxygen',
            'option_b' => 'Water',
            'option_c' => 'Helium',
            'option_d' => 'Hydrogen',
            'correct_option' => 'B',
            'marks' => 4,
        ])->assertRedirect();
        $this->post(route('suite.exams.question.add', $examId), [
            'question' => 'Boiling point of water?',
            'option_a' => '100C',
            'option_b' => '50C',
            'correct_option' => 'A',
            'marks' => 2,
        ])->assertRedirect();

        $q1 = DB::table('online_exam_questions')->where('question', 'What is H2O?')->value('id');
        $q2 = DB::table('online_exam_questions')->where('question', 'Boiling point of water?')->value('id');

        // Seed a peer attempt
        DB::table('online_exam_attempts')->insert([
            'online_exam_id' => $examId,
            'student_id' => $peerStudentId,
            'score' => 6,
            'total_marks' => 6,
            'answers' => json_encode([$q1 => 'B', $q2 => 'A']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Learner is blocked from authoring routes
        $this->actingAs($eligibleUser);
        $this->get(route('suite.exams.questions', $examId))->assertForbidden();
        $this->post(route('suite.exams.question.add', $examId), [
            'question' => 'Hack?', 'option_a' => '1', 'option_b' => '2', 'correct_option' => 'A', 'marks' => 1,
        ])->assertForbidden();

        // 3. Ineligible learner (different class) is blocked from exam attempt & submit
        $this->actingAs($wrongClassUser);
        $this->get(route('suite.exams.attempt', $examId))->assertForbidden();
        $this->post(route('suite.exams.submit', $examId), ['answers' => [$q1 => 'B']])->assertForbidden();

        // 4. Eligible learner view: no answer key, no peer selector, no peer history
        $this->actingAs($eligibleUser);
        $res = $this->get(route('suite.exams.attempt', $examId));
        $res->assertOk()
            ->assertSee('What is H2O?')
            ->assertSee('Eligible Learner (CBT-101)')
            ->assertDontSee('<select name="student_id"', false)
            ->assertDontSee('Peer Student')
            ->assertDontSee('CBT-102')
            ->assertDontSee('Question Bank')
            ->assertDontSee('correct_option');

        $questionsPassedToView = $res->viewData('questions');
        $this->assertFalse(property_exists($questionsPassedToView->first(), 'correct_option'));

        // Tampered peer student_id on submit is rejected
        $this->post(route('suite.exams.submit', $examId), [
            'student_id' => $peerStudentId,
            'answers' => [$q1 => 'B', $q2 => 'A'],
        ])->assertForbidden();

        // 5. Eligible learner submits answers and score persists accurately (4 out of 6)
        $this->post(route('suite.exams.submit', $examId), [
            'answers' => [$q1 => 'B', $q2 => 'B'], // Q1 right (4), Q2 wrong (0)
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertDatabaseHas('online_exam_attempts', [
            'online_exam_id' => $examId,
            'student_id' => $eligibleStudentId,
            'score' => 4,
            'total_marks' => 6,
        ]);

        // Learner sees own history, still not peer history
        $this->get(route('suite.exams.attempt', $examId))
            ->assertOk()
            ->assertSee('My Submitted Attempts')
            ->assertSee('4 / 6')
            ->assertDontSee('Peer Student');

        DB::table('online_exams')->where('id', $examId)->update(['status' => 'Closed']);
        $this->get(route('suite.exams.attempt', $examId))
            ->assertOk()
            ->assertSee('4 / 6')
            ->assertDontSee('Submit & Auto-Grade');
        $this->post(route('suite.exams.submit', $examId), ['answers' => [$q1 => 'B']])->assertForbidden();

        DB::table('online_exams')->where('id', $examId)->update(['status' => 'Draft']);
        $this->get(route('suite.exams.attempt', $examId))->assertForbidden();
        $this->post(route('suite.exams.submit', $examId), ['answers' => [$q1 => 'B']])->assertForbidden();

        // Staff can review the exam, but submissions must use a student in its class.
        $this->actingAs($teacher)->post(route('suite.exams.submit', $examId), [
            'student_id' => $otherClassStudentId,
            'answers' => [$q1 => 'B'],
        ])->assertForbidden();

        // 6. Staff review sees both peer and learner attempts
        $this->actingAs($teacher)
            ->get(route('suite.exams.attempt', $examId))
            ->assertOk()
            ->assertSee('Submitted Attempts (Staff Review)')
            ->assertSee('Peer Student')
            ->assertSee('Eligible Learner');
    }
}
