<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EntryResource;
use App\Models\Entry;
use App\Models\Tracker;
use App\Support\CoverImage;
use App\Support\EntryWrites;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class EntryController extends Controller
{
    public function index(Tracker $tracker): AnonymousResourceCollection
    {
        return EntryResource::collection($tracker->entries()->latest('id')->get());
    }

    public function show(Entry $entry): EntryResource
    {
        return new EntryResource($entry);
    }

    public function store(Request $request, Tracker $tracker): JsonResponse
    {
        $entry = EntryWrites::create($request, $tracker, api: true);

        return (new EntryResource($entry))->response()
            ->setStatusCode(201)->header('Location', route('api.entries.show', $entry));
    }

    public function update(Request $request, Entry $entry): EntryResource
    {
        return new EntryResource(EntryWrites::update($request, $entry, api: true));
    }

    public function destroy(Entry $entry): Response
    {
        CoverImage::remove($entry);

        return response()->noContent();
    }
}
