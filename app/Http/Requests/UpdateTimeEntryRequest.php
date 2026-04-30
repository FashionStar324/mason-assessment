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

class UpdateTimeEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'company_id'  => ['required', 'integer', 'exists:companies,id'],
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'project_id'  => ['required', 'integer', 'exists:projects,id'],
            'task_id'     => ['required', 'integer', 'exists:tasks,id'],
            'date'        => ['required', 'date_format:Y-m-d'],
            'hours'       => ['required', 'numeric', 'min:0.25', 'max:24'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $companyId  = $this->input('company_id');
            $employeeId = $this->input('employee_id');
            $projectId  = $this->input('project_id');
            $taskId     = $this->input('task_id');
            $date       = $this->input('date');

            /** @var TimeEntry $timeEntry */
            $timeEntry = $this->route('timeEntry');

            $company  = Company::with('employees:id')->find($companyId);
            $project  = Project::find($projectId);
            $task     = Task::find($taskId);
            $employee = Employee::with('projects:id')->find($employeeId);

            if ($company && $employee && !$company->employees->contains('id', $employeeId)) {
                $validator->errors()->add('employee_id', 'This employee does not belong to the selected company.');
            }

            if ($project && $project->company_id != $companyId) {
                $validator->errors()->add('project_id', 'This project does not belong to the selected company.');
            }

            if ($task && $task->company_id != $companyId) {
                $validator->errors()->add('task_id', 'This task does not belong to the selected company.');
            }

            if ($employee && $project && !$employee->projects->contains('id', $projectId)) {
                $validator->errors()->add('project_id', 'This employee is not assigned to the selected project.');
            }

            // Business rule: one project per employee per date (excluding this entry)
            $conflict = TimeEntry::where('employee_id', $employeeId)
                ->where('date', $date)
                ->where('project_id', '!=', $projectId)
                ->where('id', '!=', $timeEntry->id)
                ->exists();

            if ($conflict) {
                $validator->errors()->add(
                    'project_id',
                    'This employee already has a time entry for a different project on this date.'
                );
            }
        });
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
