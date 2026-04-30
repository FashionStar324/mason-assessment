<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class ProjectController extends Controller
{
    public function byCompany(Company $company): JsonResponse
    {
        $projects = Cache::remember("company_{$company->id}_projects", 3600, function () use ($company) {
            return $company->projects()
                ->orderBy('name')
                ->get(['id', 'name', 'company_id']);
        });

        return response()->json($projects);
    }

    /**
     * Returns projects the employee is assigned to, scoped to a specific company.
     * Used to narrow the project dropdown after selecting an employee.
     */
    public function byEmployeeAndCompany(Employee $employee, Company $company): JsonResponse
    {
        $projects = Cache::remember("employee_{$employee->id}_company_{$company->id}_projects", 3600, function () use ($employee, $company) {
            return $employee->projects()
                ->where('company_id', $company->id)
                ->orderBy('projects.name')
                ->get(['projects.id', 'projects.name', 'projects.company_id']);
        });

        return response()->json($projects);
    }
}
