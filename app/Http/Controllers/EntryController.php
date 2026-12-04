<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Models\Tracker;
use App\Support\CoverImage;
use App\Support\EntryWrites;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EntryController extends Controller
{
    public function index(Tracker $tracker): RedirectResponse
    {
        return to_route('trackers.show', $tracker);
    }

    public function create(Tracker $tracker): View
    {
        return view('entries.create', [
            'tracker' => $tracker,
            'entry' => new Entry(['status' => 'pending', 'progress_current' => 0]),
        ]);
    }

    public function store(Request $request, Tracker $tracker): RedirectResponse
    {
        EntryWrites::create($request, $tracker);

        return to_route('trackers.show', $tracker)->with('success', 'Entrada creada.');
    }

    public function show(Tracker $tracker, Entry $entry): View
    {
        return view('entries.show', compact('tracker', 'entry'));
    }

    public function edit(Tracker $tracker, Entry $entry): View
    {
        return view('entries.edit', compact('tracker', 'entry'));
    }

    public function update(Request $request, Tracker $tracker, Entry $entry): RedirectResponse
    {
        EntryWrites::update($request, $entry);

        return to_route('trackers.entries.show', [$tracker, $entry])->with('success', 'Entrada actualizada.');
    }

    public function destroy(Tracker $tracker, Entry $entry): RedirectResponse
    {
        CoverImage::remove($entry);

        return to_route('trackers.show', $tracker)->with('success', 'Entrada eliminada.');
    }
}
