<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TrackerResource;
use App\Models\Tracker;
use App\Support\TrackerWrites;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class TrackerController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return TrackerResource::collection(Tracker::withCount('entries')->orderBy('name')->orderBy('id')->get());
    }

    public function show(Tracker $tracker): TrackerResource
    {
        return new TrackerResource($tracker->loadCount('entries'));
    }

    public function store(Request $request): JsonResponse
    {
        $tracker = TrackerWrites::save($request, api: true);

        return (new TrackerResource($tracker->loadCount('entries')))->response()
            ->setStatusCode(201)->header('Location', route('api.trackers.show', $tracker));
    }

    public function update(Request $request, Tracker $tracker): TrackerResource
    {
        return new TrackerResource(TrackerWrites::save($request, $tracker, api: true)->loadCount('entries'));
    }

    public function destroy(Tracker $tracker): Response
    {
        TrackerWrites::remove($tracker);

        return response()->noContent();
    }
}
