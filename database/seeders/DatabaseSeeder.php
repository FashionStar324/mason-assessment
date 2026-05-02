<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Employee;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimeEntry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ---------- Companies ----------
        $acme    = Company::firstOrCreate(['name' => 'Acme Corp']);
        $globex  = Company::firstOrCreate(['name' => 'Globex Industries']);
        $initech = Company::firstOrCreate(['name' => 'Initech Solutions']);

        // ---------- Employees ----------
        $employees = collect([
            'John Smith', 'Jane Doe', 'Bob Johnson', 'Alice Williams',
            'Charlie Brown', 'Diana Prince', 'Eve Davis', 'Frank Miller',
            'Grace Lee', 'Henry Wilson',
        ])->map(fn ($name) => Employee::firstOrCreate(['name' => $name]));

        [$john, $jane, $bob, $alice, $charlie, $diana, $eve, $frank, $grace, $henry] = $employees;

        // ---------- Company ↔ Employee assignments ----------
        $acme->employees()->syncWithoutDetaching([$john->id, $jane->id, $bob->id, $alice->id, $henry->id]);
        $globex->employees()->syncWithoutDetaching([$charlie->id, $diana->id, $eve->id, $john->id, $henry->id]);
        $initech->employees()->syncWithoutDetaching([$frank->id, $grace->id, $bob->id, $eve->id, $henry->id]);

        // ---------- Projects ----------
        $acmeProjects = collect([
            'Website Redesign', 'Mobile App', 'Data Migration', 'CRM Integration',
        ])->map(fn ($name) => Project::firstOrCreate(['company_id' => $acme->id, 'name' => $name]));

        $globexProjects = collect([
            'Plant Control System', 'Safety Protocols', 'HR Portal', 'Inventory System',
        ])->map(fn ($name) => Project::firstOrCreate(['company_id' => $globex->id, 'name' => $name]));

        $initechProjects = collect([
            'TPS Automation', 'Database Migration', 'Employee Portal', 'Payroll System',
        ])->map(fn ($name) => Project::firstOrCreate(['company_id' => $initech->id, 'name' => $name]));

        // ---------- Employee ↔ Project assignments ----------
        // Acme
        $acmeProjects[0]->employees()->syncWithoutDetaching([$john->id, $jane->id, $alice->id]);
        $acmeProjects[1]->employees()->syncWithoutDetaching([$jane->id, $bob->id, $henry->id]);
        $acmeProjects[2]->employees()->syncWithoutDetaching([$bob->id, $alice->id]);
        $acmeProjects[3]->employees()->syncWithoutDetaching([$john->id, $henry->id]);

        // Globex
        $globexProjects[0]->employees()->syncWithoutDetaching([$charlie->id, $diana->id, $henry->id]);
        $globexProjects[1]->employees()->syncWithoutDetaching([$diana->id, $eve->id]);
        $globexProjects[2]->employees()->syncWithoutDetaching([$charlie->id, $john->id]);
        $globexProjects[3]->employees()->syncWithoutDetaching([$eve->id, $henry->id]);

        // Initech
        $initechProjects[0]->employees()->syncWithoutDetaching([$frank->id, $grace->id]);
        $initechProjects[1]->employees()->syncWithoutDetaching([$bob->id, $henry->id]);
        $initechProjects[2]->employees()->syncWithoutDetaching([$grace->id, $eve->id]);
        $initechProjects[3]->employees()->syncWithoutDetaching([$frank->id, $bob->id]);

        // ---------- Tasks ----------
        $acmeTasks = collect(['Development', 'Design', 'Testing', 'Documentation', 'Code Review'])
            ->map(fn ($name) => Task::firstOrCreate(['company_id' => $acme->id, 'name' => $name]));

        $globexTasks = collect(['Engineering', 'Safety Analysis', 'Testing', 'Reporting', 'Compliance'])
            ->map(fn ($name) => Task::firstOrCreate(['company_id' => $globex->id, 'name' => $name]));

        $initechTasks = collect(['Development', 'Analysis', 'Documentation', 'Testing', 'Meeting'])
            ->map(fn ($name) => Task::firstOrCreate(['company_id' => $initech->id, 'name' => $name]));

        // ---------- Time Entries (historical) ----------
        $today = Carbon::today();

        $entries = [
            // Acme entries
            [$acme, $john,    $acmeProjects[0], $acmeTasks[0], $today->copy()->subDays(1),  6.0],
            [$acme, $john,    $acmeProjects[0], $acmeTasks[4], $today->copy()->subDays(1),  2.0],
            [$acme, $jane,    $acmeProjects[0], $acmeTasks[1], $today->copy()->subDays(1),  7.5],
            [$acme, $alice,   $acmeProjects[0], $acmeTasks[2], $today->copy()->subDays(2),  5.0],
            [$acme, $bob,     $acmeProjects[1], $acmeTasks[0], $today->copy()->subDays(2),  8.0],
            [$acme, $henry,   $acmeProjects[1], $acmeTasks[0], $today->copy()->subDays(2),  4.0],
            [$acme, $henry,   $acmeProjects[1], $acmeTasks[3], $today->copy()->subDays(2),  4.0],
            [$acme, $bob,     $acmeProjects[2], $acmeTasks[0], $today->copy()->subDays(3),  6.5],
            [$acme, $alice,   $acmeProjects[2], $acmeTasks[3], $today->copy()->subDays(3),  3.0],
            [$acme, $john,    $acmeProjects[3], $acmeTasks[0], $today->copy()->subDays(4),  7.0],
            [$acme, $jane,    $acmeProjects[0], $acmeTasks[1], $today->copy()->subDays(5),  8.0],
            [$acme, $jane,    $acmeProjects[0], $acmeTasks[2], $today->copy()->subDays(5),  0.5],

            // Globex entries
            [$globex, $charlie, $globexProjects[0], $globexTasks[0], $today->copy()->subDays(1), 8.0],
            [$globex, $diana,   $globexProjects[0], $globexTasks[1], $today->copy()->subDays(1), 6.0],
            [$globex, $diana,   $globexProjects[1], $globexTasks[1], $today->copy()->subDays(2), 8.0],
            [$globex, $diana,   $globexProjects[1], $globexTasks[4], $today->copy()->subDays(2), 0.5],
            [$globex, $eve,     $globexProjects[1], $globexTasks[2], $today->copy()->subDays(2), 5.5],
            [$globex, $henry,   $globexProjects[0], $globexTasks[0], $today->copy()->subDays(3), 7.0],
            [$globex, $charlie, $globexProjects[2], $globexTasks[3], $today->copy()->subDays(3), 4.0],
            [$globex, $john,    $globexProjects[2], $globexTasks[3], $today->copy()->subDays(4), 3.0],
            [$globex, $eve,     $globexProjects[3], $globexTasks[0], $today->copy()->subDays(4), 8.0],

            // Initech entries
            [$initech, $frank, $initechProjects[0], $initechTasks[0], $today->copy()->subDays(1), 8.0],
            [$initech, $grace, $initechProjects[0], $initechTasks[1], $today->copy()->subDays(1), 6.0],
            [$initech, $grace, $initechProjects[0], $initechTasks[2], $today->copy()->subDays(1), 2.0],
            [$initech, $bob,   $initechProjects[1], $initechTasks[0], $today->copy()->subDays(2), 7.0],
            [$initech, $henry, $initechProjects[1], $initechTasks[0], $today->copy()->subDays(2), 5.0],
            [$initech, $eve,   $initechProjects[2], $initechTasks[3], $today->copy()->subDays(2), 6.5],
            [$initech, $grace, $initechProjects[2], $initechTasks[1], $today->copy()->subDays(3), 8.0],
            [$initech, $frank, $initechProjects[3], $initechTasks[0], $today->copy()->subDays(3), 5.0],
            [$initech, $frank, $initechProjects[3], $initechTasks[2], $today->copy()->subDays(3), 3.0],
            [$initech, $bob,   $initechProjects[3], $initechTasks[3], $today->copy()->subDays(4), 4.0],
        ];

        foreach ($entries as [$company, $employee, $project, $task, $date, $hours]) {
            TimeEntry::create([
                'company_id'  => $company->id,
                'employee_id' => $employee->id,
                'project_id'  => $project->id,
                'task_id'     => $task->id,
                'date'        => $date->format('Y-m-d'),
                'hours'       => $hours,
            ]);
        }
    }
}
