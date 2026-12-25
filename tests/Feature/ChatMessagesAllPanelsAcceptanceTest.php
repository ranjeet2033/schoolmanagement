<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ChatMessagesAllPanelsAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $classA;
    private int $studentA;
    private int $chatB;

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
            'name' => 'Alpha School', 'city' => 'Pune', 'email' => 'a@chat.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta School', 'city' => 'Delhi', 'email' => 'b@chat.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->classA = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Class 6-A', 'year' => '2026',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->studentA = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA, 'name' => 'Riya Sen',
            'admission' => 'CH-101', 'guardian' => 'Amit Sen', 'phone' => '9876543210', 'status' => 'Enrolled',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->chatB = DB::table('chat_messages')->insertGetId([
            'school_id' => $this->schoolB, 'sender_name' => 'Beta Teacher', 'recipient_name' => 'Beta Parent',
            'name' => 'Beta Secret Note', 'message' => 'Confidential B', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $roleId = fn (string $slug) => DB::table('roles')->where('slug', $slug)->value('id');

        $this->superAdmin = User::create([
            'name' => 'Super Admin', 'email' => 'sa@chat.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Super Admin', 'role_id' => $roleId('super-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->branchAdmin = User::create([
            'name' => 'Branch Admin', 'email' => 'ba@chat.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Branch Admin', 'role_id' => $roleId('branch-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->schoolAdmin = User::create([
            'name' => 'School Admin', 'email' => 'sca@chat.test', 'password' => Hash::make('Password@1234'),
            'role' => 'School Admin', 'role_id' => $roleId('school-admin'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->teacher = User::create([
            'name' => 'Amit Sharma (Teacher)', 'email' => 't@chat.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Teacher', 'role_id' => $roleId('teacher'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->accountant = User::create([
            'name' => 'Accountant', 'email' => 'acc@chat.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Accountant', 'role_id' => $roleId('accountant'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->studentUser = User::create([
            'name' => 'Amit Sen', 'email' => 'stu@chat.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Student / Parent', 'role_id' => $roleId('student-parent'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        DB::table('student_user_links')->insert([
            'school_id' => $this->schoolA, 'user_id' => $this->studentUser->id, 'student_id' => $this->studentA,
            'relationship' => 'Parent', 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_teacher_panel_chat_messages_crud_reply_filters_export_and_isolation(): void
    {
        $this->actingAs($this->teacher);

        $this->get(route('erp.index', 'chat_messages'))
            ->assertOk()
            ->assertSee('TOTAL MESSAGES')
            ->assertSee('PTM Meetings')
            ->assertDontSee('Beta Secret Note');

        // Create message (tampered school_id forced to schoolA)
        $this->post(route('erp.create', 'chat_messages'), [
            'school_id' => $this->schoolB,
            'sender_name' => 'Amit Sharma (Teacher)',
            'recipient_name' => 'Riya Sen',
            'name' => 'Homework Reminder',
            'message' => 'Please submit math sheet tomorrow.',
        ])->assertRedirect(route('erp.index', 'chat_messages'))
            ->assertSessionHasNoErrors();

        $msg = DB::table('chat_messages')->where('name', 'Homework Reminder')->first();
        $this->assertNotNull($msg);
        $this->assertSame($this->schoolA, (int) $msg->school_id);

        // Reply pre-fill works and does not duplicate Re:
        $this->get(route('erp.index', ['module' => 'chat_messages', 'new' => 1, 'reply_to' => 'Riya Sen', 'subject' => 'Re: Homework Reminder']))
            ->assertOk()
            ->assertSee('Riya Sen')
            ->assertSee('Re: Homework Reminder')
            ->assertDontSee('Re: Re:');

        // Participant filter works
        $this->get(route('erp.index', ['module' => 'chat_messages', 'participant' => 'Riya']))
            ->assertOk()
            ->assertSee('Homework Reminder');
        $this->get(route('erp.index', ['module' => 'chat_messages', 'participant' => 'NonExistent']))
            ->assertOk()
            ->assertDontSee('Homework Reminder');

        // Edit & Update
        $this->get(route('erp.index', ['module' => 'chat_messages', 'edit' => $msg->id]))->assertOk();
        $this->put(route('erp.update', ['chat_messages', $msg->id]), [
            'sender_name' => 'Amit Sharma (Teacher)',
            'recipient_name' => 'Riya Sen',
            'name' => 'Homework Reminder Updated',
            'message' => 'Updated message.',
        ])->assertRedirect(route('erp.index', 'chat_messages'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('chat_messages', ['id' => $msg->id, 'name' => 'Homework Reminder Updated']);

        // Export CSV
        $csv = $this->get(route('erp.export', 'chat_messages'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Homework Reminder Updated', $csv);
        $this->assertStringNotContainsString('Beta Secret Note', $csv);

        // Cross-school blocked
        $this->get(route('erp.index', ['module' => 'chat_messages', 'edit' => $this->chatB]))->assertForbidden();
        $this->put(route('erp.update', ['chat_messages', $this->chatB]), [
            'sender_name' => 'X', 'recipient_name' => 'Y', 'name' => 'Z', 'message' => 'Hack',
        ])->assertForbidden();
        $this->delete(route('erp.delete', ['chat_messages', $this->chatB]))->assertForbidden();

        // Delete own record
        $this->delete(route('erp.delete', ['chat_messages', $msg->id]))
            ->assertRedirect(route('erp.index', 'chat_messages'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('chat_messages', ['id' => $msg->id]);
    }

    public function test_all_other_panels_on_chat_messages_work_or_enforce_read_only_and_blocking(): void
    {
        $ownMsg = DB::table('chat_messages')->insertGetId([
            'school_id' => $this->schoolA, 'sender_name' => 'Amit Sharma', 'recipient_name' => 'Riya Sen',
            'name' => 'Progress Note', 'message' => 'Doing great!', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('chat_messages')->insert([
            'school_id' => $this->schoolA, 'sender_name' => 'Amit Sharma', 'recipient_name' => 'Another Kid',
            'name' => 'Unrelated Note', 'message' => 'Private.', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->schoolAdmin)->get(route('erp.index', 'chat_messages'))->assertOk()->assertSee('Progress Note')->assertDontSee('Beta Secret Note');
        $this->actingAs($this->superAdmin)->get(route('erp.index', 'chat_messages'))->assertOk()->assertSee('Beta Secret Note');
        $this->actingAs($this->superAdmin)->get(route('erp.index', ['module' => 'chat_messages', 'school' => $this->schoolA]))->assertOk()->assertDontSee('Beta Secret Note');
        $this->actingAs($this->branchAdmin)->get(route('erp.index', 'chat_messages'))->assertOk()->assertSee('Beta Secret Note');

        // Student / Parent: read-only, scoped strictly to linkedParticipantNames()
        $this->actingAs($this->studentUser);
        $this->get(route('erp.index', 'chat_messages'))
            ->assertOk()
            ->assertSee('Progress Note')
            ->assertDontSee('Unrelated Note')
            ->assertDontSee('Beta Secret Note')
            ->assertDontSee('>Reply<', false);
        $this->get(route('erp.index', ['module' => 'chat_messages', 'edit' => $ownMsg]))->assertForbidden();
        $this->post(route('erp.create', 'chat_messages'), [
            'sender_name' => 'Amit Sen', 'recipient_name' => 'Teacher', 'name' => 'Hi', 'message' => 'Test',
        ])->assertForbidden();
        $this->delete(route('erp.delete', ['chat_messages', $ownMsg]))->assertForbidden();

        // Accountant: completely blocked
        $this->actingAs($this->accountant);
        $this->get(route('erp.index', 'chat_messages'))->assertForbidden();
        $this->get(route('erp.export', 'chat_messages'))->assertForbidden();
        $this->post(route('erp.create', 'chat_messages'), [
            'sender_name' => 'Acc', 'recipient_name' => 'Teacher', 'name' => 'Hi', 'message' => 'Test',
        ])->assertForbidden();
    }
}
