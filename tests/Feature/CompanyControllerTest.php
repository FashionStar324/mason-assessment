<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CompanyControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_returns_200_with_companies(): void
    {
        Company::factory()->create(['name' => 'Acme']);

        $this->getJson('/api/companies')->assertOk()->assertJsonCount(1);
    }

    public function test_returns_companies_sorted_by_name(): void
    {
        Company::factory()->create(['name' => 'Zebra Corp']);
        Company::factory()->create(['name' => 'Acme Inc']);
        Company::factory()->create(['name' => 'Midway Ltd']);

        $response = $this->getJson('/api/companies');

        $response->assertOk()
                 ->assertJsonCount(3)
                 ->assertJsonPath('0.name', 'Acme Inc')
                 ->assertJsonPath('1.name', 'Midway Ltd')
                 ->assertJsonPath('2.name', 'Zebra Corp');
    }

    public function test_response_contains_only_id_and_name(): void
    {
        Company::factory()->create(['name' => 'Test Co']);

        $response = $this->getJson('/api/companies');

        $response->assertOk()->assertJsonStructure([['id', 'name']]);
        $this->assertArrayNotHasKey('created_at', $response->json(0));
    }

    public function test_returns_empty_array_when_no_companies(): void
    {
        $this->getJson('/api/companies')->assertOk()->assertExactJson([]);
    }

    public function test_result_is_cached_on_second_call(): void
    {
        Company::factory()->create(['name' => 'Original Co']);
        $this->getJson('/api/companies')->assertJsonCount(1);

        // New company added after cache is warm — should not appear
        Company::factory()->create(['name' => 'Late Co']);

        $this->getJson('/api/companies')->assertJsonCount(1);
    }
}
