<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class EmployeeControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_returns_employees_for_company(): void
    {
        $company  = Company::factory()->create();
        $employee = Employee::factory()->create(['name' => 'Alice']);
        $company->employees()->attach($employee);

        $this->getJson("/api/companies/{$company->id}/employees")
             ->assertOk()
             ->assertJsonCount(1)
             ->assertJsonPath('0.name', 'Alice');
    }

    public function test_returns_only_employees_belonging_to_company(): void
    {
        $company  = Company::factory()->create();
        $other    = Company::factory()->create();
        $emp1     = Employee::factory()->create(['name' => 'Bob']);
        $emp2     = Employee::factory()->create(['name' => 'Carol']);
        $company->employees()->attach($emp1);
        $other->employees()->attach($emp2);

        $this->getJson("/api/companies/{$company->id}/employees")
             ->assertOk()
             ->assertJsonCount(1)
             ->assertJsonPath('0.name', 'Bob');
    }

    public function test_returns_employees_sorted_by_name(): void
    {
        $company = Company::factory()->create();
        $z = Employee::factory()->create(['name' => 'Zara']);
        $a = Employee::factory()->create(['name' => 'Alice']);
        $company->employees()->attach([$z->id, $a->id]);

        $response = $this->getJson("/api/companies/{$company->id}/employees");

        $response->assertOk()
                 ->assertJsonPath('0.name', 'Alice')
                 ->assertJsonPath('1.name', 'Zara');
    }

    public function test_returns_404_for_nonexistent_company(): void
    {
        $this->getJson('/api/companies/99999/employees')->assertNotFound();
    }

    public function test_returns_empty_array_when_company_has_no_employees(): void
    {
        $company = Company::factory()->create();

        $this->getJson("/api/companies/{$company->id}/employees")
             ->assertOk()
             ->assertExactJson([]);
    }
}
