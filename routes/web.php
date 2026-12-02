<?php

use App\Http\Controllers\EntryController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\TrackerController;
use App\Support\CoverImage;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => to_route('trackers.index'));
Route::get('/portadas/{filename}', fn (string $filename) => CoverImage::response($filename))
    ->where('filename', '[a-zA-Z0-9]{40}\.(jpg|jpeg|png|webp)')
    ->name('covers.show');

Route::get('/actividad', [LibraryController::class, 'activity'])->name('library.activity');
Route::get('/estadisticas', [LibraryController::class, 'statistics'])->name('library.statistics');
Route::get('/configuracion', [LibraryController::class, 'settings'])->name('library.settings');
Route::put('/configuracion', [LibraryController::class, 'updateSettings'])->name('library.settings.update');

Route::resource('trackers', TrackerController::class);
Route::resource('trackers.entries', EntryController::class)->scoped();
