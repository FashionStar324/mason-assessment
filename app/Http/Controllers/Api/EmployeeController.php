<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class EmployeeController extends Controller
{
    public function byCompany(Company $company): JsonResponse
    {
        $employees = Cache::remember("company_{$company->id}_employees", 3600, function () use ($company) {
            return $company->employees()
                ->orderBy('employees.name')
                ->get(['employees.id', 'employees.name']);
        });

        return response()->json($employees);
    }
}
