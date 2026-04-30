<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BulkStoreTimeEntryRequest;
use App\Http\Requests\UpdateTimeEntryRequest;
use App\Http\Resources\TimeEntryResource;
use App\Models\TimeEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TimeEntryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = TimeEntry::with([
            'company:id,name',
            'employee:id,name',
            'project:id,name',
            'task:id,name',
        ]);

        if ($request->filled('company_id') && $request->company_id !== 'all') {
            $query->where('company_id', (int) $request->company_id);
        }

        $allowed = ['date', 'hours'];
        $sortBy  = in_array($request->sort_by, $allowed) ? $request->sort_by : 'date';
        $sortDir = $request->sort_dir === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sortBy, $sortDir)->orderByDesc('id');

        $perPage = min((int) $request->get('per_page', 50), 200);
        $entries = $query->paginate($perPage);

        return response()->json([
            'data' => TimeEntryResource::collection($entries->items()),
            'meta' => [
                'current_page' => $entries->currentPage(),
                'last_page'    => $entries->lastPage(),
                'per_page'     => $entries->perPage(),
                'total'        => $entries->total(),
            ],
        ]);
    }

    public function store(BulkStoreTimeEntryRequest $request): JsonResponse
    {
        $created = [];
        foreach ($request->validated()['entries'] as $entry) {
            $created[] = TimeEntry::create($entry);
        }

        $ids   = array_map(fn ($e) => $e->id, $created);
        $fresh = TimeEntry::with(['company:id,name', 'employee:id,name', 'project:id,name', 'task:id,name'])
            ->whereIn('id', $ids)
            ->orderByDesc('id')
            ->get();

        return response()->json(TimeEntryResource::collection($fresh), 201);
    }

    public function update(UpdateTimeEntryRequest $request, TimeEntry $timeEntry): JsonResponse
    {
        $timeEntry->update($request->validated());
        $timeEntry->load(['company:id,name', 'employee:id,name', 'project:id,name', 'task:id,name']);

        return response()->json(new TimeEntryResource($timeEntry));
    }

    public function destroy(TimeEntry $timeEntry): JsonResponse
    {
        $timeEntry->delete();
        return response()->json(null, 204);
    }
}
