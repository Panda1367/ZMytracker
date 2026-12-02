<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Models\Tracker;
use App\Support\EntryStatus;
use App\Support\LibrarySettings;
use App\Support\TrackerSchema;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LibraryController extends Controller
{
    public function activity(): View
    {
        return view('library.activity', [
            'created' => Entry::with('tracker')->latest()->orderByDesc('id')->limit(12)->get(),
            'updated' => Entry::with('tracker')->whereColumn('updated_at', '>', 'created_at')
                ->orWhere('metadata->_zmytrack->edited', true)
                ->latest('updated_at')->orderByDesc('id')->limit(12)->get(),
        ]);
    }

    public function statistics(): View
    {
        $statuses = array_fill_keys(array_keys(EntryStatus::LABELS), 0);
        foreach (Entry::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status') as $status => $count) {
            $statuses[EntryStatus::normalize($status)] += (int) $count;
        }

        $categories = array_fill_keys(array_keys(TrackerSchema::TEMPLATES), 0);
        $totals = Entry::join('trackers', 'trackers.id', '=', 'entries.tracker_id')
            ->selectRaw('trackers.template_key, count(*) as total')->groupBy('trackers.template_key')->pluck('total', 'template_key');
        foreach ($totals as $key => $count) {
            $categories[TrackerSchema::key((string) $key)] += (int) $count;
        }

        return view('library.statistics', ['trackerCount' => Tracker::count(), 'statuses' => $statuses, 'categories' => $categories]);
    }

    public function settings(): View
    {
        return view('library.settings', ['settings' => LibrarySettings::get()]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $settings = $request->validate([
            'sort' => ['required', 'in:name,recent'],
            'density' => ['required', 'in:comfortable,compact'],
        ], ['required' => 'Selecciona una opción.', 'in' => 'Selecciona una opción válida.']);

        if (! LibrarySettings::save($settings)) {
            return back()->withErrors(['density' => 'No se pudo guardar la configuración.']);
        }

        return to_route('library.settings')->with('success', 'Configuración guardada.');
    }
}
