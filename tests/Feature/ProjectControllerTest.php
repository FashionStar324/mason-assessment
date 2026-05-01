<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ProjectControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_by_company_returns_projects_for_company(): void
    {
        $company = Company::factory()->create();
        Project::factory()->create(['company_id' => $company->id, 'name' => 'Alpha']);
        Project::factory()->create(['name' => 'Other']);

        $this->getJson("/api/companies/{$company->id}/projects")
             ->assertOk()
             ->assertJsonCount(1)
             ->assertJsonPath('0.name', 'Alpha');
    }

    public function test_by_company_returns_projects_sorted_by_name(): void
    {
        $company = Company::factory()->create();
        Project::factory()->create(['company_id' => $company->id, 'name' => 'Zeta']);
        Project::factory()->create(['company_id' => $company->id, 'name' => 'Alpha']);

        $response = $this->getJson("/api/companies/{$company->id}/projects");

        $response->assertOk()
                 ->assertJsonPath('0.name', 'Alpha')
                 ->assertJsonPath('1.name', 'Zeta');
    }

    public function test_by_company_returns_404_for_nonexistent_company(): void
    {
        $this->getJson('/api/companies/99999/projects')->assertNotFound();
    }

    public function test_by_employee_and_company_returns_assigned_projects(): void
    {
        $company  = Company::factory()->create();
        $employee = Employee::factory()->create();
        $assigned = Project::factory()->create(['company_id' => $company->id, 'name' => 'Assigned']);
        $other    = Project::factory()->create(['company_id' => $company->id, 'name' => 'Not Assigned']);
        $employee->projects()->attach($assigned);

        $this->getJson("/api/employees/{$employee->id}/companies/{$company->id}/projects")
             ->assertOk()
             ->assertJsonCount(1)
             ->assertJsonPath('0.name', 'Assigned');
    }

    public function test_by_employee_and_company_excludes_other_company_projects(): void
    {
        $company  = Company::factory()->create();
        $other    = Company::factory()->create();
        $employee = Employee::factory()->create();

        $proj1 = Project::factory()->create(['company_id' => $company->id]);
        $proj2 = Project::factory()->create(['company_id' => $other->id]);
        $employee->projects()->attach([$proj1->id, $proj2->id]);

        $this->getJson("/api/employees/{$employee->id}/companies/{$company->id}/projects")
             ->assertOk()
             ->assertJsonCount(1)
             ->assertJsonPath('0.id', $proj1->id);
    }

    public function test_by_employee_and_company_returns_404_for_nonexistent_employee(): void
    {
        $company = Company::factory()->create();
        $this->getJson("/api/employees/99999/companies/{$company->id}/projects")->assertNotFound();
    }
}
