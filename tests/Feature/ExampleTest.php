<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_requires_authentication(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get('/')->assertOk()->assertSee('School overview');
    }

    public function test_first_administrator_setup_is_local_and_closes_after_registration(): void
    {
        $this->app->instance('env', 'local');
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.20'])
            ->get(route('setup'))->assertNotFound();

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
        $this->get(route('setup'))->assertOk();
        $this->post(route('setup'), [
            'name' => 'Administrator', 'email' => 'admin@example.com',
            'password' => 'A test password 123', 'password_confirmation' => 'A test password 123',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->get(route('dashboard'))->assertOk()->assertSee('Administrator account created');
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->get(route('setup'))->assertNotFound();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_every_administration_module_renders_its_entry_form(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (array_keys(config('erp')) as $module) {
            $this->get(route('erp.index', ['module' => $module, 'new' => 1]))
                ->assertOk()->assertSee('Save record');
        }
    }

    public function test_school_records_can_be_saved_edited_and_exported(): void
    {
        $this->actingAs(User::factory()->create());
        $data = ['name' => 'Example School', 'city' => 'Delhi', 'email' => 'school@example.com', 'status' => 'Active'];
        $this->post(route('erp.create', 'schools'), $data)->assertSessionHasNoErrors()->assertRedirect();
        $id = DB::table('schools')->value('id');
        $this->get(route('erp.index', ['module' => 'schools', 'edit' => $id]))->assertOk()->assertSee('Example School');
        $this->put(route('erp.update', ['schools', $id]), ['city' => 'Pune'] + $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('schools', ['id' => $id, 'city' => 'Pune']);
        $export = $this->get(route('erp.export', ['module' => 'schools', 'q' => 'Pune']));
        $export->assertDownload('schools.csv');
        $this->assertStringContainsString('Pune', $export->streamedContent());
        $this->get(route('reports'))->assertOk()->assertSee('Example School');
        $this->delete(route('erp.delete', ['schools', $id]))->assertRedirect();
        $this->assertDatabaseMissing('schools', ['id' => $id]);
    }

    public function test_student_cannot_reference_a_class_in_another_school(): void
    {
        $this->actingAs(User::factory()->create());
        $school = ['name' => 'Campus', 'city' => 'Delhi', 'email' => 'school@example.com', 'status' => 'Active'];
        $first = DB::table('schools')->insertGetId($school);
        $second = DB::table('schools')->insertGetId($school);
        $class = DB::table('classes')->insertGetId(['school_id' => $second, 'name' => '8 A', 'year' => '2026–27']);
        $this->post(route('erp.create', 'students'), [
            'school_id' => $first, 'class_id' => $class, 'name' => 'Student',
            'admission' => 'S-01', 'guardian' => 'Guardian', 'phone' => '1002003000', 'status' => 'Enrolled',
        ])->assertSessionHasErrors('class_id');
        $this->assertDatabaseCount('students', 0);
    }
}


