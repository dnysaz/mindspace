<?php

namespace App\Http\Controllers;

use App\Models\Folder;
use App\Models\Note;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class NoteController extends Controller
{
    public function index(Request $request): Response
    {
        $query = auth()->user()->notes()->with('folder');

        if ($request->filled('folder_id')) {
            $query->where('folder_id', $request->folder_id);
        } else {
            $query->whereNull('folder_id');
        }

        $notes = $query->orderBy('created_at', 'desc')->get();

        $folders = auth()->user()->folders()->withCount('notes')->orderBy('name')->get();

        return Inertia::render('Notes/Index', [
            'notes' => $notes,
            'folders' => $folders,
            'selectedFolder' => $request->folder_id,
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Notes/Create', [
            'folderId' => $request->folder_id,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'nullable|string',
            'folder_id' => 'nullable|string|exists:note_folders,id',
        ]);

        $note = auth()->user()->notes()->create($validated);

        $redirectParams = [];
        if ($note->folder_id) {
            $redirectParams['folder_id'] = $note->folder_id;
        }

        return Redirect::route('notes.index', $redirectParams);
    }

    public function bulkMove(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'note_ids' => 'required|array',
            'note_ids.*' => 'string',
            'folder_id' => 'nullable|string',
        ]);

        $notes = Note::whereIn('id', $validated['note_ids'])
            ->where('user_id', auth()->id())
            ->get();

        foreach ($notes as $note) {
            $note->update(['folder_id' => $validated['folder_id'] ?? null]);
        }

        return Redirect::route('notes.index', ['folder_id' => $validated['folder_id'] ?? null]);
    }

    public function bulkDelete(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'note_ids' => 'required|array',
            'note_ids.*' => 'string',
        ]);

        Note::whereIn('id', $validated['note_ids'])
            ->where('user_id', auth()->id())
            ->delete();

        return Redirect::route('notes.index');
    }

    public function edit(Note $note): Response
    {
        if ($note->user_id !== auth()->id()) {
            abort(403);
        }

        return Inertia::render('Notes/Edit', ['note' => $note]);
    }

    public function update(Request $request, Note $note): RedirectResponse
    {
        if ($note->user_id !== auth()->id()) {
            abort(403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'nullable|string',
        ]);

        $note->update($validated);

        return Redirect::route('notes.edit', $note);
    }

    public function destroy(Note $note): RedirectResponse
    {
        if ($note->user_id !== auth()->id()) {
            abort(403);
        }

        $note->delete();

        return Redirect::route('notes.index');
    }
}
