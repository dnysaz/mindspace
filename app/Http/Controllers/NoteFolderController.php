<?php

namespace App\Http\Controllers;

use App\Models\Folder;
use App\Models\Note;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Response;

class NoteFolderController extends Controller
{
    public function index(): JsonResponse
    {
        $folders = auth()->user()->folders()
            ->withCount('notes')
            ->orderBy('name')
            ->get();

        return Response::json(['folders' => $folders]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'color' => 'nullable|string|max:7',
        ]);

        auth()->user()->folders()->create([
            'name' => $validated['name'],
            'color' => $validated['color'] ?? '#fdd835',
        ]);

        return Redirect::route('notes.index');
    }

    public function update(Request $request, Folder $folder): RedirectResponse
    {
        if ($folder->user_id !== auth()->id()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'color' => 'nullable|string|max:7',
        ]);

        $folder->update($validated);

        $redirectParams = [];
        if ($request->filled('folder_id')) {
            $redirectParams['folder_id'] = $request->folder_id;
        }

        return Redirect::route('notes.index', $redirectParams);
    }

    public function destroy(Request $request, Folder $folder): RedirectResponse
    {
        if ($folder->user_id !== auth()->id()) {
            abort(403);
        }

        // Delete all notes in the folder
        Note::where('folder_id', $folder->id)->where('user_id', auth()->id())->delete();
        $folder->delete();

        return Redirect::route('notes.index');
    }
}
