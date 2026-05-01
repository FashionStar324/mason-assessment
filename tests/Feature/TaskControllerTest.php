<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class TaskControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_returns_tasks_for_company(): void
    {
        $company = Company::factory()->create();
        Task::factory()->create(['company_id' => $company->id, 'name' => 'Development']);
        Task::factory()->create(['name' => 'Other Task']);

        $this->getJson("/api/companies/{$company->id}/tasks")
             ->assertOk()
             ->assertJsonCount(1)
             ->assertJsonPath('0.name', 'Development');
    }

    public function test_returns_tasks_sorted_by_name(): void
    {
        $company = Company::factory()->create();
        Task::factory()->create(['company_id' => $company->id, 'name' => 'Testing']);
        Task::factory()->create(['company_id' => $company->id, 'name' => 'Analysis']);

        $response = $this->getJson("/api/companies/{$company->id}/tasks");

        $response->assertOk()
                 ->assertJsonPath('0.name', 'Analysis')
                 ->assertJsonPath('1.name', 'Testing');
    }

    public function test_returns_404_for_nonexistent_company(): void
    {
        $this->getJson('/api/companies/99999/tasks')->assertNotFound();
    }

    public function test_returns_empty_array_when_company_has_no_tasks(): void
    {
        $company = Company::factory()->create();

        $this->getJson("/api/companies/{$company->id}/tasks")
             ->assertOk()
             ->assertExactJson([]);
    }
}
