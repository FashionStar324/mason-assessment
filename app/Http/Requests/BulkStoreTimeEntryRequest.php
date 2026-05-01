<?php

namespace App\Http\Requests;

use App\Models\Company;
use App\Models\Employee;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimeEntry;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class BulkStoreTimeEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'entries'                => ['required', 'array', 'min:1'],
            'entries.*.company_id'   => ['required', 'integer', 'exists:companies,id'],
            'entries.*.employee_id'  => ['required', 'integer', 'exists:employees,id'],
            'entries.*.project_id'   => ['required', 'integer', 'exists:projects,id'],
            'entries.*.task_id'      => ['required', 'integer', 'exists:tasks,id'],
            'entries.*.date'         => ['required', 'date_format:Y-m-d'],
            'entries.*.hours'        => ['required', 'numeric', 'min:0.25', 'max:24'],
        ];
    }

    public function messages(): array
    {
        return [
            'entries.*.company_id.required'  => 'Company is required.',
            'entries.*.employee_id.required' => 'Employee is required.',
            'entries.*.project_id.required'  => 'Project is required.',
            'entries.*.task_id.required'     => 'Task is required.',
            'entries.*.date.required'        => 'Date is required.',
            'entries.*.date.date_format'     => 'Date must be in YYYY-MM-DD format.',
            'entries.*.hours.required'       => 'Hours is required.',
            'entries.*.hours.min'            => 'Hours must be at least 0.25.',
            'entries.*.hours.max'            => 'Hours cannot exceed 24.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $entries = $this->input('entries', []);

            // Pre-load models to avoid N+1 in validation
            $companyIds  = collect($entries)->pluck('company_id')->filter()->unique()->values()->all();
            $employeeIds = collect($entries)->pluck('employee_id')->filter()->unique()->values()->all();
            $projectIds  = collect($entries)->pluck('project_id')->filter()->unique()->values()->all();
            $taskIds     = collect($entries)->pluck('task_id')->filter()->unique()->values()->all();

            $companies = Company::with('employees:id')->whereIn('id', $companyIds)->get()->keyBy('id');
            $projects  = Project::whereIn('id', $projectIds)->get()->keyBy('id');
            $tasks     = Task::whereIn('id', $taskIds)->get()->keyBy('id');
            $employees = Employee::with('projects:id')->whereIn('id', $employeeIds)->get()->keyBy('id');

            foreach ($entries as $i => $entry) {
                // Skip rows that already failed basic validation
                if ($validator->errors()->hasAny(["entries.{$i}.company_id", "entries.{$i}.employee_id", "entries.{$i}.project_id", "entries.{$i}.task_id"])) {
                    continue;
                }

                $companyId  = $entry['company_id']  ?? null;
                $employeeId = $entry['employee_id']  ?? null;
                $projectId  = $entry['project_id']   ?? null;
                $taskId     = $entry['task_id']      ?? null;
                $date       = $entry['date']         ?? null;

                $company  = $companies->get($companyId);
                $project  = $projects->get($projectId);
                $task     = $tasks->get($taskId);
                $employee = $employees->get($employeeId);

                // Employee belongs to company
                if ($company && $employee) {
                    $belongsToCompany = $company->employees->contains('id', $employeeId);
                    if (!$belongsToCompany) {
                        $validator->errors()->add("entries.{$i}.employee_id", 'This employee does not belong to the selected company.');
                    }
                }

                // Project belongs to company
                if ($project && $project->company_id !== (int) $companyId) {
                    $validator->errors()->add("entries.{$i}.project_id", 'This project does not belong to the selected company.');
                }

                // Task belongs to company
                if ($task && $task->company_id !== (int) $companyId) {
                    $validator->errors()->add("entries.{$i}.task_id", 'This task does not belong to the selected company.');
                }

                // Employee is assigned to project
                if ($employee && $project) {
                    $assignedToProject = $employee->projects->contains('id', $projectId);
                    if (!$assignedToProject) {
                        $validator->errors()->add("entries.{$i}.project_id", 'This employee is not assigned to the selected project.');
                    }
                }

                // Business rule: one project per employee per date
                if ($employeeId && $projectId && $date) {
                    $this->validateOneProjectPerDay($validator, $i, $employeeId, $projectId, $date, $entries);
                }
            }
        });
    }

    private function validateOneProjectPerDay(
        Validator $validator,
        int $index,
        int $employeeId,
        int $projectId,
        string $date,
        array $allEntries
    ): void {
        // Check existing DB entries
        $conflictInDb = TimeEntry::where('employee_id', $employeeId)
            ->where('date', $date)
            ->where('project_id', '!=', $projectId)
            ->exists();

        if ($conflictInDb) {
            $validator->errors()->add(
                "entries.{$index}.project_id",
                'This employee already has a time entry for a different project on this date.'
            );
            return;
        }

        // Check within the submitted batch
        foreach ($allEntries as $j => $other) {
            if ($j === $index) {
                continue;
            }
            $sameEmployee      = ($other['employee_id'] ?? null) == $employeeId;
            $sameDate          = ($other['date'] ?? null) == $date;
            $differentProject  = ($other['project_id'] ?? null) != $projectId;

            if ($sameEmployee && $sameDate && $differentProject) {
                $validator->errors()->add(
                    "entries.{$index}.project_id",
                    'Two rows in this batch assign the same employee to different projects on the same date.'
                );
                return;
            }
        }
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json([
                'message' => 'Validation failed.',
                'errors'  => $validator->errors(),
            ], 422)
        );
    }
}
