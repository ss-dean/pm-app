<?php

use App\Http\Controllers\BacklogItemController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SprintController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('projects.index')
        : view('landing');
})->name('landing');

Route::get('/dashboard', function () {
    return redirect()->route('projects.index');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('/projects/suggest-profile', [ProjectController::class, 'suggestProfile'])->name('projects.suggest');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])->name('projects.edit');
    Route::put('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::post('/projects/{project}/activate', [ProjectController::class, 'activate'])->name('projects.activate');
    Route::get('/projects/{project}/sprints', [SprintController::class, 'index'])->name('projects.sprints');
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');

    Route::get('/projects/{project}/backlog', [BacklogItemController::class, 'index'])->name('projects.backlog.index');
    Route::post('/projects/{project}/backlog', [BacklogItemController::class, 'store'])->name('projects.backlog.store');
    Route::post('/projects/{project}/backlog/reorder', [BacklogItemController::class, 'reorder'])->name('projects.backlog.reorder');

    Route::scopeBindings()->group(function () {
        Route::get('/projects/{project}/backlog/{backlogItem}', [BacklogItemController::class, 'show'])->name('projects.backlog.show');
        Route::put('/projects/{project}/backlog/{backlogItem}', [BacklogItemController::class, 'update'])->name('projects.backlog.update');
        Route::delete('/projects/{project}/backlog/{backlogItem}', [BacklogItemController::class, 'destroy'])->name('projects.backlog.destroy');
        Route::post('/projects/{project}/backlog/{backlogItem}/block', [BacklogItemController::class, 'block'])->name('projects.backlog.block');
        Route::delete('/projects/{project}/backlog/{backlogItem}/block', [BacklogItemController::class, 'unblock'])->name('projects.backlog.unblock');
    });

    Route::get('/projects/{project}/board', [BoardController::class, 'index'])->name('projects.board.index');
    Route::post('/projects/{project}/board/move', [BoardController::class, 'move'])->name('projects.board.move');
    Route::put('/projects/{project}/board/wip-limits', [BoardController::class, 'updateWipLimits'])->name('projects.board.wip-limits.update');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
