<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Employee;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

class TimeEntryFactory extends Factory
{
    public function definition(): array
    {
        $company  = Company::factory()->create();
        $employee = Employee::factory()->create();
        $company->employees()->attach($employee);
        $project  = Project::factory()->create(['company_id' => $company->id]);
        $employee->projects()->attach($project);
        $task     = Task::factory()->create(['company_id' => $company->id]);

        return [
            'company_id'  => $company->id,
            'employee_id' => $employee->id,
            'project_id'  => $project->id,
            'task_id'     => $task->id,
            'date'        => $this->faker->dateTimeBetween('-30 days')->format('Y-m-d'),
            'hours'       => $this->faker->randomElement([0.5, 1.0, 2.0, 4.0, 8.0]),
        ];
    }
}
