<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FollowUpController;
use App\Http\Controllers\MilestoneController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\PublicProjectController;
use App\Http\Controllers\PublicRevisionController;
use App\Http\Controllers\RevisionController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public project page (read-only, no login)
|--------------------------------------------------------------------------
*/
Route::get('/p/{token}', [PublicProjectController::class, 'show'])
    ->where('token', '[A-Za-z0-9]{48}')
    ->name('public.projects.show');

Route::post('/p/{token}/revisi', [PublicRevisionController::class, 'store'])
    ->where('token', '[A-Za-z0-9]{48}')
    ->middleware('throttle:10,1')
    ->name('public.projects.revisions.store');

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('auth.google.callback');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Internal application
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    // Module 1 — Client Tracker
    Route::resource('clients', ClientController::class);
    Route::post('clients/{client}/follow-ups', [FollowUpController::class, 'store'])
        ->name('clients.follow-ups.store');

    // Module 2 — Projects & tasks
    Route::resource('projects', ProjectController::class);
    Route::get('projects/{project}/mingguan', [ProjectController::class, 'weekly'])
        ->name('projects.weekly');
    Route::get('projects/{project}/laporan', [ProjectController::class, 'report'])
        ->name('projects.report');
    Route::patch('projects/{project}/public', [ProjectController::class, 'togglePublic'])
        ->name('projects.public.toggle');
    Route::post('projects/{project}/public/regenerate', [ProjectController::class, 'regeneratePublic'])
        ->name('projects.public.regenerate');

    Route::get('projects/{project}/tasks/create', [TaskController::class, 'create'])
        ->name('projects.tasks.create');
    Route::post('projects/{project}/tasks', [TaskController::class, 'store'])
        ->name('projects.tasks.store');
    Route::get('tasks/{task}/edit', [TaskController::class, 'edit'])->name('tasks.edit');
    Route::put('tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::patch('tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.status');
    Route::delete('tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

    Route::post('projects/{project}/milestones', [MilestoneController::class, 'store'])
        ->name('projects.milestones.store');
    Route::patch('milestones/{milestone}/toggle', [MilestoneController::class, 'toggle'])
        ->name('milestones.toggle');
    Route::delete('milestones/{milestone}', [MilestoneController::class, 'destroy'])
        ->name('milestones.destroy');

    Route::patch('revisions/{revision}', [RevisionController::class, 'update'])
        ->name('revisions.update');

    // Director-only user management (policy enforced)
    Route::resource('users', UserController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::post('users/{user}/reset-password', [UserController::class, 'resetPassword'])
        ->name('users.reset-password');
});
