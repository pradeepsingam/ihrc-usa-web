<?php

use App\Filament\Resources\FormSubmissionResource;
use App\Models\FormDefinition;
use App\Models\FormSubmission;
use App\Models\Page;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::redirect('/', '/admin');

// Files uploaded with website forms are private: only logged-in admins can open them.
Route::get('/admin/submissions/{submission}/files/{key}', function (FormSubmission $submission, string $key) {
    abort_unless(auth()->check() && auth()->user()->can('view', $submission), 403);
    // Membership Officers only see application forms, not e.g. complaints.
    abort_unless(FormSubmissionResource::getEloquentQuery()->whereKey($submission->id)->exists(), 403);
    $file = $submission->files[$key] ?? abort(404);

    return Storage::disk('local')->download($file['path'], $file['name']);
})->middleware('web')->name('admin.submission-file');

// Resolve freshly published CMS links before the next static website build.
Route::get('/forms/{slug}', function (string $slug) {
    abort_unless(FormDefinition::where('slug', $slug)->where('is_published', true)->exists(), 404);
    $rendered = public_path('forms/'.$slug.'/index.html');
    $entry = is_file($rendered) ? $rendered : public_path('index.html');
    abort_unless(is_file($entry), 404);

    return response()->file($entry, ['Content-Type' => 'text/html; charset=UTF-8', 'Cache-Control' => 'no-store']);
})->where('slug', '[A-Za-z0-9_-]+')->name('public.form');

Route::get('/{slug}', function (string $slug) {
    abort_unless(Page::where('slug', $slug)->where('is_published', true)->exists(), 404);
    $entry = public_path('index.html');
    abort_unless(is_file($entry), 404);

    return response()->file($entry, ['Content-Type' => 'text/html; charset=UTF-8', 'Cache-Control' => 'no-store']);
})->where('slug', '[A-Za-z0-9_-]+')->name('public.page');
