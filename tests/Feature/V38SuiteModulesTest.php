<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class V38SuiteModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_new_erp_and_suite_modules_render(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (array_keys(config('erp')) as $module) {
            $this->get(route('erp.index', $module))->assertOk();
        }

        $this->get(route('suite.navigator'))->assertOk()->assertSee('ERP Navigator');
        $this->get(route('suite.reports-360'))->assertOk()->assertSee('360° Reports Suite');
        $this->get(route('suite.hpc'))->assertOk()->assertSee('Holistic Progress Card');
        $this->get(route('suite.canteen-pos'))->assertOk()->assertSee('Canteen POS');
        $this->get(route('suite.id-cards'))->assertOk()->assertSee('ID Cards Generator');
        $this->get(route('suite.ai-assistant'))->assertOk()->assertSee('AI Assistant');
        $this->get(route('suite.import-hub'))->assertOk()->assertSee('Import Hub');
        $this->get(route('suite.undo-center'))->assertOk()->assertSee('Undo Center');
        $this->get(route('suite.apps-center'))->assertOk()->assertSee('Apps Center');
    }

    public function test_lead_conversion_import_undo_canteen_pos_and_ai_assistant_work(): void
    {
        $this->actingAs(User::factory()->create());

        $schoolId = DB::table('schools')->insertGetId([
            'name' => 'Apex School', 'city' => 'Delhi', 'email' => 'apex@test.edu', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        // Lead -> Student conversion
        $leadId = DB::table('leads')->insertGetId([
            'school_id' => $schoolId, 'name' => 'Karan Mehta', 'phone' => '9988776655', 'status' => 'New',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->post(route('suite.leads.convert', $leadId))->assertRedirect();
        $this->assertDatabaseHas('leads', ['id' => $leadId, 'status' => 'Converted']);
        $this->assertDatabaseHas('students', ['school_id' => $schoolId, 'name' => 'Karan Mehta']);

        // Import Hub & Undo
        $this->post(route('suite.import-hub.run'), [
            'school_id' => $schoolId,
            'module' => 'classes',
            'csv_data' => "name,year\nGrade 5 - A,2026-27\nGrade 6 - B,2026-27",
        ])->assertRedirect();
        $this->assertDatabaseHas('classes', ['school_id' => $schoolId, 'name' => 'Grade 5 - A']);
        $batchId = DB::table('import_batches')->value('id');
        $this->post(route('suite.import-hub.undo', $batchId))->assertRedirect();
        $this->assertDatabaseMissing('classes', ['school_id' => $schoolId, 'name' => 'Grade 5 - A']);

        // Canteen Wallet & POS
        $studentId = DB::table('students')->where('name', 'Karan Mehta')->value('id');
        DB::table('canteen_wallets')->insert([
            'school_id' => $schoolId, 'student_id' => $studentId, 'balance' => 500, 'daily_limit' => 200,
            'status' => 'Active', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->post(route('suite.canteen.charge'), [
            'student_id' => $studentId, 'items_summary' => 'Sandwich', 'total_amount' => 80, 'payment_mode' => 'Campus Wallet',
        ])->assertRedirect();
        $this->assertDatabaseHas('canteen_wallets', ['student_id' => $studentId, 'balance' => 420.00]);

        // Undo Center (Setting rollback & Student Recycle Bin)
        $historyId = DB::table('settings_history')->insertGetId([
            'setting_key' => 'platform_name', 'old_value' => 'Old ERP', 'new_value' => 'New ERP',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->post(route('suite.undo-center.setting', $historyId))->assertRedirect();
        $this->assertDatabaseHas('platform_settings', ['key' => 'platform_name', 'value' => 'Old ERP']);

        DB::table('students')->where('id', $studentId)->update(['deleted_at' => now()]);
        $this->post(route('suite.undo-center.restore-student', $studentId))->assertRedirect();
        $this->assertDatabaseHas('students', ['id' => $studentId, 'deleted_at' => null]);

        // AI Assistant grounded query
        $this->post(route('suite.ai-assistant'), ['prompt' => 'How many students?'])
            ->assertOk()
            ->assertSee('Directory Count: 1 active students');

        // LMS Lessons, CBT Questions, Payroll Slip & Free-Room Finder
        $courseId = DB::table('online_courses')->insertGetId([
            'school_id' => $schoolId, 'name' => 'Physics 101', 'instructor' => 'Dr. Rao',
            'price' => 0, 'status' => 'Published', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->get(route('suite.courses.manage', $courseId))->assertOk()->assertSee('Physics 101');
        $this->post(route('suite.courses.lesson', $courseId), [
            'title' => 'Kinematics', 'lesson_type' => 'Video', 'duration_min' => 20,
        ])->assertRedirect();
        $this->assertDatabaseHas('course_lessons', ['online_course_id' => $courseId, 'title' => 'Kinematics']);

        $classId = DB::table('classes')->insertGetId([
            'school_id' => $schoolId, 'name' => '10 A', 'year' => '2026-27', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $examId = DB::table('online_exams')->insertGetId([
            'school_id' => $schoolId, 'class_id' => $classId, 'name' => 'Science CBT',
            'question_type' => 'MCQ', 'duration_minutes' => 30, 'maximum' => 50,
            'exam_date' => now()->toDateString(), 'status' => 'Published', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->get(route('suite.exams.questions', $examId))->assertOk()->assertSee('Science CBT');
        $this->post(route('suite.exams.question.add', $examId), [
            'question' => 'H2O is?', 'option_a' => 'Water', 'option_b' => 'Oxygen', 'correct_option' => 'A', 'marks' => 5,
        ])->assertRedirect();
        $this->assertDatabaseHas('online_exam_questions', ['online_exam_id' => $examId, 'option_a' => 'Water']);

        $staffId = DB::table('staff')->insertGetId([
            'school_id' => $schoolId, 'name' => 'Neha Verma', 'email' => 'neha@test.edu', 'position' => 'Teacher',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $payrollId = DB::table('payrolls')->insertGetId([
            'school_id' => $schoolId, 'staff_id' => $staffId, 'name' => '2026-12',
            'basic_salary' => 40000, 'allowances' => 5000, 'deductions' => 1000, 'net_salary' => 44000,
            'status' => 'Paid', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->get(route('suite.payrolls.slip', $payrollId))->assertOk()->assertSee('44,000.00');
        $this->get(route('suite.rooms-finder'))->assertOk()->assertSee('Free-Room Finder');
    }
}
