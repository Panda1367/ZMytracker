<?php

namespace App\Http\Controllers;

use App\Models\Tracker;
use App\Support\LibrarySettings;
use App\Support\TrackerWrites;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrackerController extends Controller
{
    public function index(): View
    {
        $settings = LibrarySettings::get();
        $trackers = Tracker::withCount('entries');
        $settings['sort'] === 'recent' ? $trackers->latest('id') : $trackers->orderBy('name')->orderBy('id');

        return view('trackers.index', ['trackers' => $trackers->get(), 'settings' => $settings]);
    }

    public function create(): View
    {
        return view('trackers.create', [
            'tracker' => new Tracker(['type' => 'custom', 'color' => '#A78BFA']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        TrackerWrites::save($request);

        return to_route('trackers.index')->with('success', 'Tracker creado.');
    }

    public function show(Tracker $tracker): View
    {
        $entries = $tracker->entries()->latest('id')->get();

        return view('entries.index', ['tracker' => $tracker, 'entries' => $entries, 'settings' => LibrarySettings::get()]);
    }

    public function edit(Tracker $tracker): View
    {
        return view('trackers.edit', compact('tracker'));
    }

    public function update(Request $request, Tracker $tracker): RedirectResponse
    {
        TrackerWrites::save($request, $tracker);

        return to_route('trackers.index')->with('success', 'Tracker actualizado.');
    }

    public function destroy(Tracker $tracker): RedirectResponse
    {
        TrackerWrites::remove($tracker);

        return to_route('trackers.index')->with('success', 'Tracker eliminado.');
    }
}
