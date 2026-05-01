<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimeEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimeEntryControllerTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function createSetup(): array
    {
        $company  = Company::factory()->create();
        $employee = Employee::factory()->create();
        $company->employees()->attach($employee);
        $project  = Project::factory()->create(['company_id' => $company->id]);
        $employee->projects()->attach($project);
        $task     = Task::factory()->create(['company_id' => $company->id]);

        return compact('company', 'employee', 'project', 'task');
    }

    private function validEntry(array $setup, array $overrides = []): array
    {
        return array_merge([
            'company_id'  => $setup['company']->id,
            'employee_id' => $setup['employee']->id,
            'project_id'  => $setup['project']->id,
            'task_id'     => $setup['task']->id,
            'date'        => '2026-05-01',
            'hours'       => 8.0,
        ], $overrides);
    }

    // -------------------------------------------------------------------------
    // Index
    // -------------------------------------------------------------------------

    public function test_index_returns_paginated_entries(): void
    {
        TimeEntry::factory()->count(3)->create();

        $response = $this->getJson('/api/time-entries');

        $response->assertOk()
                 ->assertJsonStructure([
                     'data' => [['id', 'company', 'employee', 'project', 'task', 'date', 'hours']],
                     'meta' => ['current_page', 'last_page', 'per_page', 'total'],
                 ])
                 ->assertJsonPath('meta.total', 3);
    }

    public function test_index_filters_by_company_id(): void
    {
        $s1 = $this->createSetup();
        $s2 = $this->createSetup();

        TimeEntry::factory()->create($this->validEntry($s1));
        TimeEntry::factory()->create($this->validEntry($s2));

        $response = $this->getJson("/api/time-entries?company_id={$s1['company']->id}");

        $response->assertOk()->assertJsonPath('meta.total', 1);
        $this->assertEquals($s1['company']->id, $response->json('data.0.company.id'));
    }

    public function test_index_returns_all_when_company_id_is_all(): void
    {
        TimeEntry::factory()->count(2)->create();

        $this->getJson('/api/time-entries?company_id=all')
             ->assertOk()
             ->assertJsonPath('meta.total', 2);
    }

    public function test_index_sorts_by_date_ascending(): void
    {
        $s = $this->createSetup();
        TimeEntry::factory()->create($this->validEntry($s, ['date' => '2026-04-01']));
        TimeEntry::factory()->create($this->validEntry($s, ['date' => '2026-05-01']));

        $response = $this->getJson('/api/time-entries?sort_by=date&sort_dir=asc');

        $response->assertOk();
        $this->assertLessThanOrEqual(
            $response->json('data.1.date'),
            $response->json('data.0.date')
        );
    }

    public function test_index_respects_per_page(): void
    {
        TimeEntry::factory()->count(5)->create();

        $this->getJson('/api/time-entries?per_page=2')
             ->assertOk()
             ->assertJsonPath('meta.per_page', 2)
             ->assertJsonCount(2, 'data');
    }

    // -------------------------------------------------------------------------
    // Store
    // -------------------------------------------------------------------------

    public function test_store_creates_entries_and_returns_201(): void
    {
        $s = $this->createSetup();

        $response = $this->postJson('/api/time-entries', [
            'entries' => [$this->validEntry($s)],
        ]);

        $response->assertStatus(201)->assertJsonCount(1);
        $this->assertDatabaseHas('time_entries', [
            'company_id'  => $s['company']->id,
            'employee_id' => $s['employee']->id,
            'hours'       => 8.0,
        ]);
    }

    public function test_store_creates_multiple_entries(): void
    {
        $s = $this->createSetup();

        $this->postJson('/api/time-entries', [
            'entries' => [
                $this->validEntry($s, ['date' => '2026-05-01', 'hours' => 4]),
                $this->validEntry($s, ['date' => '2026-05-02', 'hours' => 6]),
            ],
        ])->assertStatus(201)->assertJsonCount(2);

        $this->assertDatabaseCount('time_entries', 2);
    }

    public function test_store_returns_422_when_entries_missing(): void
    {
        $this->postJson('/api/time-entries', [])
             ->assertStatus(422)
             ->assertJsonValidationErrors(['entries']);
    }

    public function test_store_returns_422_when_required_fields_missing(): void
    {
        $response = $this->postJson('/api/time-entries', [
            'entries' => [['hours' => 4]],
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors([
                     'entries.0.company_id',
                     'entries.0.employee_id',
                     'entries.0.project_id',
                     'entries.0.task_id',
                     'entries.0.date',
                 ]);
    }

    public function test_store_returns_422_when_hours_below_minimum(): void
    {
        $s = $this->createSetup();

        $this->postJson('/api/time-entries', [
            'entries' => [$this->validEntry($s, ['hours' => 0.1])],
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['entries.0.hours']);
    }

    public function test_store_returns_422_when_hours_above_maximum(): void
    {
        $s = $this->createSetup();

        $this->postJson('/api/time-entries', [
            'entries' => [$this->validEntry($s, ['hours' => 25])],
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['entries.0.hours']);
    }

    public function test_store_returns_422_when_employee_not_in_company(): void
    {
        $s            = $this->createSetup();
        $otherEmployee = Employee::factory()->create();

        $this->postJson('/api/time-entries', [
            'entries' => [$this->validEntry($s, ['employee_id' => $otherEmployee->id])],
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['entries.0.employee_id']);
    }

    public function test_store_returns_422_when_project_not_in_company(): void
    {
        $s           = $this->createSetup();
        $otherProject = Project::factory()->create();

        $this->postJson('/api/time-entries', [
            'entries' => [$this->validEntry($s, ['project_id' => $otherProject->id])],
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['entries.0.project_id']);
    }

    public function test_store_returns_422_when_task_not_in_company(): void
    {
        $s        = $this->createSetup();
        $otherTask = Task::factory()->create();

        $this->postJson('/api/time-entries', [
            'entries' => [$this->validEntry($s, ['task_id' => $otherTask->id])],
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['entries.0.task_id']);
    }

    public function test_store_returns_422_when_employee_not_assigned_to_project(): void
    {
        $s           = $this->createSetup();
        $unassigned  = Project::factory()->create(['company_id' => $s['company']->id]);

        $this->postJson('/api/time-entries', [
            'entries' => [$this->validEntry($s, ['project_id' => $unassigned->id])],
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['entries.0.project_id']);
    }

    public function test_store_returns_422_for_duplicate_project_on_same_day_in_db(): void
    {
        $s = $this->createSetup();

        // Create an existing entry on the same employee+date with a DIFFERENT project
        $otherProject = Project::factory()->create(['company_id' => $s['company']->id]);
        $s['employee']->projects()->attach($otherProject);
        TimeEntry::factory()->create($this->validEntry($s, [
            'project_id' => $otherProject->id,
            'date'       => '2026-05-01',
        ]));

        $this->postJson('/api/time-entries', [
            'entries' => [$this->validEntry($s, ['date' => '2026-05-01'])],
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['entries.0.project_id']);
    }

    public function test_store_returns_422_for_duplicate_project_across_batch(): void
    {
        $s = $this->createSetup();
        $otherProject = Project::factory()->create(['company_id' => $s['company']->id]);
        $s['employee']->projects()->attach($otherProject);

        $this->postJson('/api/time-entries', [
            'entries' => [
                $this->validEntry($s, ['date' => '2026-05-01']),
                $this->validEntry($s, ['date' => '2026-05-01', 'project_id' => $otherProject->id]),
            ],
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['entries.1.project_id']);
    }

    public function test_store_allows_same_project_multiple_times_on_same_day(): void
    {
        $s = $this->createSetup();

        $this->postJson('/api/time-entries', [
            'entries' => [
                $this->validEntry($s, ['date' => '2026-05-01', 'hours' => 4]),
                $this->validEntry($s, ['date' => '2026-05-01', 'hours' => 4]),
            ],
        ])->assertStatus(201);
    }

    // -------------------------------------------------------------------------
    // Update
    // -------------------------------------------------------------------------

    public function test_update_modifies_entry_and_returns_200(): void
    {
        $s     = $this->createSetup();
        $entry = TimeEntry::factory()->create($this->validEntry($s, ['hours' => 4]));

        $response = $this->putJson("/api/time-entries/{$entry->id}", $this->validEntry($s, ['hours' => 6]));

        $response->assertOk()->assertJsonPath('hours', 6.0);
        $this->assertDatabaseHas('time_entries', ['id' => $entry->id, 'hours' => 6]);
    }

    public function test_update_returns_422_when_employee_not_in_company(): void
    {
        $s     = $this->createSetup();
        $entry = TimeEntry::factory()->create($this->validEntry($s));
        $other = Employee::factory()->create();

        $this->putJson("/api/time-entries/{$entry->id}", $this->validEntry($s, ['employee_id' => $other->id]))
             ->assertStatus(422)
             ->assertJsonValidationErrors(['employee_id']);
    }

    public function test_update_returns_422_when_project_not_assigned_to_employee(): void
    {
        $s           = $this->createSetup();
        $entry       = TimeEntry::factory()->create($this->validEntry($s));
        $unassigned  = Project::factory()->create(['company_id' => $s['company']->id]);

        $this->putJson("/api/time-entries/{$entry->id}", $this->validEntry($s, ['project_id' => $unassigned->id]))
             ->assertStatus(422)
             ->assertJsonValidationErrors(['project_id']);
    }

    public function test_update_returns_422_for_conflicting_project_on_same_day(): void
    {
        $s = $this->createSetup();

        $otherProject = Project::factory()->create(['company_id' => $s['company']->id]);
        $s['employee']->projects()->attach($otherProject);

        // Existing entry with different project on same day
        TimeEntry::factory()->create($this->validEntry($s, [
            'project_id' => $otherProject->id,
            'date'       => '2026-05-01',
        ]));

        $entry = TimeEntry::factory()->create($this->validEntry($s, ['date' => '2026-05-02']));

        // Update entry's date to the conflicting day
        $this->putJson("/api/time-entries/{$entry->id}", $this->validEntry($s, ['date' => '2026-05-01']))
             ->assertStatus(422)
             ->assertJsonValidationErrors(['project_id']);
    }

    public function test_update_returns_404_for_nonexistent_entry(): void
    {
        $s = $this->createSetup();

        $this->putJson('/api/time-entries/99999', $this->validEntry($s))->assertNotFound();
    }

    // -------------------------------------------------------------------------
    // Destroy
    // -------------------------------------------------------------------------

    public function test_destroy_deletes_entry_and_returns_204(): void
    {
        $entry = TimeEntry::factory()->create();

        $this->deleteJson("/api/time-entries/{$entry->id}")->assertNoContent();
        $this->assertDatabaseMissing('time_entries', ['id' => $entry->id]);
    }

    public function test_destroy_returns_404_for_nonexistent_entry(): void
    {
        $this->deleteJson('/api/time-entries/99999')->assertNotFound();
    }
}
