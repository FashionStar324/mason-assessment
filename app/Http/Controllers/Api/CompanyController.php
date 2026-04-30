<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class CompanyController extends Controller
{
    public function index(): JsonResponse
    {
        $companies = Cache::remember('companies', 3600, function () {
            return Company::orderBy('name')->get(['id', 'name']);
        });

        return response()->json($companies);
    }
}
