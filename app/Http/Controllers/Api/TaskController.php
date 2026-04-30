<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class TaskController extends Controller
{
    public function byCompany(Company $company): JsonResponse
    {
        $tasks = Cache::remember("company_{$company->id}_tasks", 3600, function () use ($company) {
            return $company->tasks()
                ->orderBy('name')
                ->get(['id', 'name', 'company_id']);
        });

        return response()->json($tasks);
    }
}
