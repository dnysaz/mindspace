<?php

namespace App\Http\Controllers;

use App\Models\Todo;
use App\Models\TodoItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class TodoController extends Controller
{
    public function index(): Response
    {
        $todos = auth()->user()->todos()
            ->whereNull('project_id')
            ->with('items')
            ->orderBy('created_at', 'desc')
            ->get();

        return Inertia::render('Todos/Index', ['todos' => $todos]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        auth()->user()->todos()->create($validated);

        return Redirect::route('todos.index');
    }

    public function update(Request $request, Todo $todo): RedirectResponse
    {
        if ($todo->user_id !== auth()->id()) {
            abort(403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
        ]);

        $todo->update($validated);

        return Redirect::route('todos.index');
    }

    public function show(Todo $todo): Response
    {
        if ($todo->user_id !== auth()->id()) {
            abort(403);
        }

        $todo->load('items');

        return Inertia::render('Todos/Show', ['todo' => $todo]);
    }

    public function destroy(Todo $todo): RedirectResponse
    {
        if ($todo->user_id !== auth()->id()) {
            abort(403);
        }

        $todo->delete();

        return Redirect::route('todos.index');
    }

    // ── Item routes ──

    public function storeItem(Request $request, Todo $todo): JsonResponse
    {
        if ($todo->user_id !== auth()->id()) {
            abort(403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
        ]);

        $item = $todo->items()->create([
            'title' => $validated['title'],
            'is_completed' => false,
        ]);

        return response()->json($item);
    }

    public function updateItem(Request $request, Todo $todo, TodoItem $item): JsonResponse
    {
        if ($todo->user_id !== auth()->id() || $item->todo_list_id !== $todo->id) {
            abort(403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
        ]);

        $item->update($validated);

        return response()->json($item);
    }

    public function toggleItem(Request $request, Todo $todo, TodoItem $item): JsonResponse
    {
        if ($todo->user_id !== auth()->id() || $item->todo_list_id !== $todo->id) {
            abort(403);
        }

        $item->update(['is_completed' => !$item->is_completed]);

        return response()->json($item);
    }

    public function destroyItem(Request $request, Todo $todo, TodoItem $item): JsonResponse
    {
        if ($todo->user_id !== auth()->id() || $item->todo_list_id !== $todo->id) {
            abort(403);
        }

        $item->delete();

        return response()->json(['ok' => true]);
    }
}
