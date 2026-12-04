<?php

use App\Http\Controllers\Api\EntryController;
use App\Http\Controllers\Api\TrackerController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/trackers', [TrackerController::class, 'index'])->name('api.trackers.index');
Route::post('/trackers', [TrackerController::class, 'store'])->name('api.trackers.store');
Route::get('/trackers/{tracker}', [TrackerController::class, 'show'])->whereNumber('tracker')->name('api.trackers.show');
Route::match(['put', 'patch'], '/trackers/{tracker}', [TrackerController::class, 'update'])->whereNumber('tracker')->name('api.trackers.update');
Route::delete('/trackers/{tracker}', [TrackerController::class, 'destroy'])->whereNumber('tracker')->name('api.trackers.destroy');
Route::get('/trackers/{tracker}/entries', [EntryController::class, 'index'])->whereNumber('tracker')->name('api.trackers.entries.index');
Route::post('/trackers/{tracker}/entries', [EntryController::class, 'store'])->whereNumber('tracker')->name('api.trackers.entries.store');
Route::get('/entries/{entry}', [EntryController::class, 'show'])->whereNumber('entry')->name('api.entries.show');
Route::match(['put', 'patch'], '/entries/{entry}', [EntryController::class, 'update'])->whereNumber('entry')->name('api.entries.update');
Route::delete('/entries/{entry}', [EntryController::class, 'destroy'])->whereNumber('entry')->name('api.entries.destroy');
