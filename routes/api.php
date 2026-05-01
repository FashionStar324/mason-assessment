<?php

use App\Http\Controllers\Api\AiController;
use App\Http\Controllers\Api\CompanyController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\TimeEntryController;
use Illuminate\Support\Facades\Route;

// Reference data (cached, read-only)
Route::get('/companies', [CompanyController::class, 'index']);
Route::get('/companies/{company}/employees', [EmployeeController::class, 'byCompany']);
Route::get('/companies/{company}/projects', [ProjectController::class, 'byCompany']);
Route::get('/companies/{company}/tasks', [TaskController::class, 'byCompany']);

// Scoped project list: only projects the employee is assigned to, within a company
Route::get('/employees/{employee}/companies/{company}/projects', [ProjectController::class, 'byEmployeeAndCompany']);

// Time entries
Route::get('/time-entries', [TimeEntryController::class, 'index']);
Route::post('/time-entries', [TimeEntryController::class, 'store']);
Route::put('/time-entries/{timeEntry}', [TimeEntryController::class, 'update']);
Route::delete('/time-entries/{timeEntry}', [TimeEntryController::class, 'destroy']);

// AI entry parsing
Route::post('/ai/parse-entry', [AiController::class, 'parseEntry']);
