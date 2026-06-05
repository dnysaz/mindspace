<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectCard;
use App\Models\ProjectColumn;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function index(): Response
    {
        $projects = auth()->user()->projects()
            ->orderBy('created_at', 'desc')
            ->get();

        return Inertia::render('Projects/Index', ['projects' => $projects]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $project = auth()->user()->projects()->create($validated);

        return Redirect::route('projects.show', $project);
    }

    public function show(Project $project): Response
    {
        if ($project->user_id !== auth()->id()) {
            abort(403);
        }

        $project->load(['columns.cards']);

        return Inertia::render('Projects/Show', ['project' => $project]);
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        if ($project->user_id !== auth()->id()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:active,completed,archived',
        ]);

        $project->update($validated);

        return Redirect::route('projects.show', $project);
    }

    public function destroy(Project $project): RedirectResponse
    {
        if ($project->user_id !== auth()->id()) {
            abort(403);
        }

        $project->delete();

        return Redirect::route('projects.index');
    }

    // ── Columns ──

    public function storeColumn(Request $request, Project $project): JsonResponse
    {
        if ($project->user_id !== auth()->id()) abort(403);

        $validated = $request->validate(['name' => 'required|string|max:255']);

        $maxPos = $project->columns()->max('position') ?? -1;
        $column = $project->columns()->create([
            'name' => $validated['name'],
            'position' => $maxPos + 1,
        ]);

        return response()->json($column);
    }

    public function updateColumn(Request $request, Project $project, ProjectColumn $column): JsonResponse
    {
        if ($project->user_id !== auth()->id()) abort(403);

        $validated = $request->validate(['name' => 'required|string|max:255']);
        $column->update($validated);

        return response()->json($column);
    }

    public function destroyColumn(Project $project, ProjectColumn $column): JsonResponse
    {
        if ($project->user_id !== auth()->id()) abort(403);

        $column->cards()->delete();
        $column->delete();

        return response()->json(['ok' => true]);
    }

    // ── Cards ──

    public function storeCard(Request $request, Project $project, ProjectColumn $column): JsonResponse
    {
        if ($project->user_id !== auth()->id()) abort(403);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $maxPos = $column->cards()->max('position') ?? -1;
        $card = $column->cards()->create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? '',
            'position' => $maxPos + 1,
        ]);

        return response()->json($card);
    }

    public function updateCard(Request $request, Project $project, ProjectCard $card): JsonResponse
    {
        if ($project->user_id !== auth()->id()) abort(403);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $card->update($validated);

        return response()->json($card);
    }

    public function destroyCard(Project $project, ProjectCard $card): JsonResponse
    {
        if ($project->user_id !== auth()->id()) abort(403);

        $card->delete();

        return response()->json(['ok' => true]);
    }

    public function moveCard(Request $request, Project $project, ProjectCard $card): JsonResponse
    {
        if ($project->user_id !== auth()->id()) abort(403);

        $validated = $request->validate([
            'column_id' => 'required|exists:project_columns,id',
            'position' => 'required|integer|min:0',
        ]);

        $card->update([
            'project_column_id' => $validated['column_id'],
            'position' => $validated['position'],
        ]);

        // Re-order positions in the target column
        $cards = ProjectCard::where('project_column_id', $validated['column_id'])
            ->where('id', '!=', $card->id)
            ->orderBy('position')
            ->get();

        $pos = 0;
        foreach ($cards as $c) {
            if ($pos === (int)$validated['position']) $pos++;
            $c->update(['position' => $pos]);
            $pos++;
        }

        return response()->json($card);
    }
}
