<?php

use App\Http\Controllers\BrainstormController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\NoteFolderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TodoController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
    ]);
});

Route::get('/dashboard', function () {
    $user = auth()->user();

    return Inertia::render('Dashboard', [
        'stats' => [
            'notes_count' => $user->notes()->count(),
            'projects_count' => $user->projects()->count(),
            'todos_total' => $user->todos()->count(),
            'recent_notes' => $user->notes()->latest()->take(5)->get(),
            'recent_todos' => $user->todos()->with('items')->latest()->take(5)->get(),
        ],
    ]);
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    // Share endpoints
    Route::post('/notes/{note}/share', [App\Http\Controllers\ShareController::class, 'shareNote'])->name('notes.share');
    Route::post('/folders/{folder}/share', [App\Http\Controllers\ShareController::class, 'shareFolder'])->name('folders.share');
    Route::post('/todos/{todo}/share', [App\Http\Controllers\ShareController::class, 'shareTodo'])->name('todos.share');

    // Shared access (folders requires auth)
    Route::get('/shared/f/{token}', [App\Http\Controllers\ShareController::class, 'accessFolder'])->name('shared.folder');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::resource('notes', NoteController::class)->except(['show']);
    Route::post('/notes/bulk-move', [NoteController::class, 'bulkMove'])->name('notes.bulk-move');
    Route::post('/notes/bulk-delete', [NoteController::class, 'bulkDelete'])->name('notes.bulk-delete');
    Route::resource('folders', NoteFolderController::class)->only(['store', 'update', 'destroy']);
    Route::resource('projects', ProjectController::class)->except(['create', 'edit']);

    // Project Kanban routes
    Route::post('/projects/{project}/columns', [ProjectController::class, 'storeColumn'])->name('projects.columns.store');
    Route::put('/projects/{project}/columns/{column}', [ProjectController::class, 'updateColumn'])->name('projects.columns.update');
    Route::delete('/projects/{project}/columns/{column}', [ProjectController::class, 'destroyColumn'])->name('projects.columns.destroy');
    Route::post('/projects/{project}/columns/{column}/cards', [ProjectController::class, 'storeCard'])->name('projects.cards.store');
    Route::put('/projects/{project}/cards/{card}', [ProjectController::class, 'updateCard'])->name('projects.cards.update');
    Route::delete('/projects/{project}/cards/{card}', [ProjectController::class, 'destroyCard'])->name('projects.cards.destroy');
    Route::put('/projects/{project}/cards/{card}/move', [ProjectController::class, 'moveCard'])->name('projects.cards.move');

    Route::resource('todos', TodoController::class)->except(['create', 'edit']);

    // Todo item routes
    Route::post('/todos/{todo}/items', [TodoController::class, 'storeItem'])->name('todos.items.store');
    Route::put('/todos/{todo}/items/{item}', [TodoController::class, 'updateItem'])->name('todos.items.update');
    Route::post('/todos/{todo}/items/{item}/toggle', [TodoController::class, 'toggleItem'])->name('todos.items.toggle');
    Route::delete('/todos/{todo}/items/{item}', [TodoController::class, 'destroyItem'])->name('todos.items.destroy');

    Route::get('/brainstorm', [BrainstormController::class, 'index'])->name('brainstorm.index');
    Route::post('/brainstorm/new', [BrainstormController::class, 'startNew'])->name('brainstorm.new');
    Route::post('/brainstorm', [BrainstormController::class, 'store'])->name('brainstorm.store');
    Route::get('/brainstorm/{brainstormSession}', [BrainstormController::class, 'show'])->name('brainstorm.show');
    Route::post('/brainstorm/{brainstormSession}/chat', [BrainstormController::class, 'chat'])->name('brainstorm.chat');
    Route::post('/brainstorm/{brainstormSession}/save-as-note', [BrainstormController::class, 'saveAsNote'])->name('brainstorm.save-as-note');
    Route::get('/brainstorm/{brainstormSession}/delete', [BrainstormController::class, 'destroy'])->name('brainstorm.destroy');
    Route::get('/brainstorm/note-status/{noteId}', [BrainstormController::class, 'noteStatus'])->name('brainstorm.note-status');
});

Route::get('/auth/google', [App\Http\Controllers\SocialiteController::class, 'redirect'])->name('auth.google');
Route::get('/auth/google/callback', [App\Http\Controllers\SocialiteController::class, 'callback'])->name('auth.google.callback');

// Public shared note access (no auth required)
Route::get('/shared/n/{token}', [App\Http\Controllers\ShareController::class, 'accessNote'])->name('shared.note');
Route::get('/shared/n/{token}/save', [App\Http\Controllers\ShareController::class, 'saveSharedNote'])->name('shared.note.save');

// Public shared todo access
Route::get('/shared/t/{token}', [App\Http\Controllers\ShareController::class, 'accessTodo'])->name('shared.todo');
Route::get('/shared/t/{token}/save', [App\Http\Controllers\ShareController::class, 'saveSharedTodo'])->name('shared.todo.save');

require __DIR__.'/auth.php';
