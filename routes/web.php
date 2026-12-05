<?php

use App\Http\Controllers\EditorController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SiteController::class, 'create'])->name('sites.create');
Route::post('/sites', [SiteController::class, 'store'])->name('sites.store');
Route::get('/sites/{site}', [SiteController::class, 'show'])->name('sites.show');
Route::post('/sites/{site}/process', [SiteController::class, 'process'])->name('sites.process');
Route::post('/sites/{site}/extract', [SiteController::class, 'extract'])->name('sites.extract');
Route::get('/sites/{site}/review', [SiteController::class, 'review'])->name('sites.review');
Route::post('/sites/{site}/review', [SiteController::class, 'answer'])->name('sites.answer');
Route::post('/sites/{site}/generate', [SiteController::class, 'generate'])->name('sites.generate');
Route::get('/sites/{site}/preview', [SiteController::class, 'preview'])->name('sites.preview');
Route::get('/sites/{site}/edit', [EditorController::class, 'edit'])->name('sites.edit');
Route::post('/sites/{site}/sections/{section}', [EditorController::class, 'update'])->name('sections.update');
Route::post('/sites/{site}/sections/{section}/regenerate', [EditorController::class, 'regenerate'])->name('sections.regenerate');
Route::post('/sites/{site}/publish', [EditorController::class, 'publish'])->name('sites.publish');
Route::post('/sites/{site}/unpublish', [EditorController::class, 'unpublish'])->name('sites.unpublish');
Route::get('/s/{slug}', [PublicSiteController::class, 'show'])->where('slug', '[a-z0-9\-]+')->name('sites.public');
Route::post('/sites/{site}/notes', [SiteController::class, 'addNotes'])->name('sites.notes');
