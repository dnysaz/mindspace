<?php

namespace App\Http\Controllers;

use App\Models\Folder;
use App\Models\Note;
use App\Models\Todo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ShareController extends Controller
{
    public function shareNote(Note $note): JsonResponse
    {
        if ($note->user_id !== auth()->id()) {
            abort(403);
        }

        if (!$note->share_token) {
            $note->update(['share_token' => Str::random(32)]);
        }

        $url = route('shared.note', $note->share_token);

        return response()->json(['url' => $url, 'token' => $note->share_token]);
    }

    public function shareFolder(Folder $folder): JsonResponse
    {
        if ($folder->user_id !== auth()->id()) {
            abort(403);
        }

        if (!$folder->share_token) {
            $folder->update(['share_token' => Str::random(32)]);
        }

        $url = route('shared.folder', $folder->share_token);

        return response()->json(['url' => $url, 'token' => $folder->share_token]);
    }

    public function accessNote(string $token)
    {
        $note = Note::where('share_token', $token)->firstOrFail();

        // Owner opens own link → just redirect to existing note
        if (auth()->check() && $note->user_id === auth()->id()) {
            return Redirect::route('notes.edit', $note);
        }

        // Logged-in user → save to their Shared folder
        if (auth()->check()) {
            $sharedFolder = auth()->user()->folders()->firstOrCreate(
                ['name' => 'Shared'],
                ['color' => '#fdd835'],
            );

            $copy = auth()->user()->notes()->create([
                'title' => $note->title,
                'content' => $note->content,
                'folder_id' => $sharedFolder->id,
            ]);

            return Redirect::route('notes.index', ['folder_id' => $sharedFolder->id]);
        }

        // Guest → render public view
        return View::make('shared-note', [
            'title' => $note->title,
            'content' => $note->content,
            'author' => $note->user->name,
            'date' => $note->created_at->format('d M Y'),
            'token' => $token,
        ]);
    }

    public function saveSharedNote(string $token)
    {
        $note = Note::where('share_token', $token)->firstOrFail();

        if (!Auth::check()) {
            return Redirect::route('login');
        }

        $sharedFolder = Auth::user()->folders()->firstOrCreate(
            ['name' => 'Shared'],
            ['color' => '#fdd835'],
        );

        $copy = Auth::user()->notes()->create([
            'title' => $note->title,
            'content' => $note->content,
            'folder_id' => $sharedFolder->id,
        ]);

        return Redirect::route('notes.index', ['folder_id' => $sharedFolder->id]);
    }

    public function shareTodo(Todo $todo): JsonResponse
    {
        if ($todo->user_id !== auth()->id()) {
            abort(403);
        }

        if (!$todo->share_token) {
            $todo->update(['share_token' => Str::random(32)]);
        }

        $url = route('shared.todo', $todo->share_token);

        return response()->json(['url' => $url, 'token' => $todo->share_token]);
    }

    public function accessTodo(string $token)
    {
        $todo = Todo::with('items')->where('share_token', $token)->firstOrFail();

        if (auth()->check() && $todo->user_id === auth()->id()) {
            return Redirect::route('todos.show', $todo);
        }

        if (auth()->check()) {
            $copy = auth()->user()->todos()->create([
                'title' => $todo->title . ' (shared)',
            ]);

            foreach ($todo->items as $item) {
                $copy->items()->create([
                    'title' => $item->title,
                    'is_completed' => $item->is_completed,
                ]);
            }

            return Redirect::route('todos.show', $copy);
        }

        return View::make('shared-todo', [
            'title' => $todo->title,
            'items' => $todo->items,
            'author' => $todo->user->name,
            'date' => $todo->created_at->format('d M Y'),
            'token' => $token,
        ]);
    }

    public function saveSharedTodo(string $token)
    {
        $todo = Todo::with('items')->where('share_token', $token)->firstOrFail();

        if (!Auth::check()) {
            return Redirect::route('login');
        }

        $copy = Auth::user()->todos()->create([
            'title' => $todo->title . ' (shared)',
        ]);

        foreach ($todo->items as $item) {
            $copy->items()->create([
                'title' => $item->title,
                'is_completed' => $item->is_completed,
            ]);
        }

        return Redirect::route('todos.show', $copy);
    }

    public function accessFolder(string $token): RedirectResponse
    {
        $original = Folder::where('share_token', $token)->firstOrFail();

        if ($original->user_id === auth()->id()) {
            return Redirect::route('notes.index', ['folder_id' => $original->id]);
        }

        $newFolder = auth()->user()->folders()->create([
            'name' => $original->name,
            'color' => $original->color,
        ]);

        foreach ($original->notes as $note) {
            auth()->user()->notes()->create([
                'title' => $note->title,
                'content' => $note->content,
                'folder_id' => $newFolder->id,
            ]);
        }

        return Redirect::route('notes.index', ['folder_id' => $newFolder->id]);
    }
}
