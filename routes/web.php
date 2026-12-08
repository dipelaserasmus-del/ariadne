<?php

use App\Http\Controllers\ArchiveController;
use Illuminate\Support\Facades\Route;

// ΑΡΙΑΔΝΗ: read-only. Every page is a GET; nothing here writes (no form posts, no sign-in: the owner, 2026-12-07).
Route::get('/', [ArchiveController::class, 'home'])->name('home');
Route::get('/search', [ArchiveController::class, 'search'])->name('search');
// AR05: how many protocols a search finds per year, as JSON, for ΘΗΣΕΑΣ's server
Route::get('/search/count', [ArchiveController::class, 'count'])->name('search.count');
Route::get('/status', [ArchiveController::class, 'status'])->name('status');
Route::get('/{year}', [ArchiveController::class, 'year'])->whereNumber('year')->name('year');
Route::get('/{year}/register/{month}', [ArchiveController::class, 'month'])->whereNumber('year')
    ->where('month', '\d{4}-\d{2}|undated')->name('month');
Route::get('/{year}/deleted', [ArchiveController::class, 'deleted'])->whereNumber('year')->name('deleted');
Route::get('/{year}/protocol/{number}', [ArchiveController::class, 'protocol'])->whereNumber(['year', 'number'])->name('protocol');
Route::get('/{year}/file/{id}', [ArchiveController::class, 'file'])->whereNumber(['year', 'id'])->name('file');
