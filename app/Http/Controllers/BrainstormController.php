<?php

namespace App\Http\Controllers;

use App\Ai\Agents\BrainstormAgent;
use App\Models\BrainstormSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class BrainstormController extends Controller
{
    public function index(): Response
    {
        $sessions = BrainstormSession::where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->get();

        return Inertia::render('Brainstorm/Index', ['sessions' => $sessions]);
    }

    public function startNew(): RedirectResponse
    {
        $user = auth()->user();

        $greeting = "Halo {$user->name}! Ada rencana brainstorming apa hari ini?";

        $session = $user->brainstormSessions()->create([
            'title' => 'New Session',
            'prompt' => '',
            'response' => $greeting,
            'messages' => [
                ['role' => 'assistant', 'content' => $greeting],
            ],
        ]);

        return Redirect::route('brainstorm.show', $session);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'prompt' => 'required|string',
            'personality' => 'nullable|string',
        ]);

        $user = auth()->user();
        $userName = $user->name;

        $recentNotes = $user->notes()
            ->latest()
            ->take(3)
            ->get(['title', 'content'])
            ->map(fn ($n) => "- {$n->title}: " . str($n->content)->words(15))
            ->implode("\n");

        $aiResponse = $this->promptAgent(
            $userName, $recentNotes, $validated['prompt'],
            $validated['personality'] ?? null, []
        );

        $greeting = "Halo {$userName}! Ada rencana brainstorming apa hari ini?";

        $session = $user->brainstormSessions()->create([
            'title' => str($validated['prompt'])->words(8),
            'prompt' => $validated['prompt'],
            'response' => $aiResponse,
            'messages' => [
                ['role' => 'assistant', 'content' => $greeting],
                ['role' => 'user', 'content' => $validated['prompt']],
                ['role' => 'assistant', 'content' => $aiResponse],
            ],
        ]);

        return Redirect::route('brainstorm.show', $session);
    }

    public function chat(Request $request, BrainstormSession $brainstormSession): JsonResponse
    {
        if ($brainstormSession->user_id !== auth()->id()) {
            abort(403);
        }

        $validated = $request->validate([
            'prompt' => 'required|string',
            'personality' => 'nullable|string',
        ]);

        session_write_close();

        $user = auth()->user();
        $userName = $user->name;

        $messages = $brainstormSession->messages ?? [];
        $previousMessages = collect($messages)
            ->take(-10)
            ->map(fn ($m) => [
                'role' => $m['role'],
                'content' => $m['content'],
            ])->toArray();

        $recentNotes = $user->notes()
            ->latest()
            ->take(3)
            ->get(['title', 'content'])
            ->map(fn ($n) => "- {$n->title}: " . str($n->content)->words(15))
            ->implode("\n");

        $aiResponse = $this->promptAgent(
            $userName, $recentNotes, $validated['prompt'],
            $validated['personality'] ?? null, $previousMessages
        );

        $messages[] = ['role' => 'user', 'content' => $validated['prompt']];
        $messages[] = ['role' => 'assistant', 'content' => $aiResponse];

        $brainstormSession->update([
            'messages' => $messages,
            'response' => $aiResponse,
        ]);

        return response()->json([
            'message' => $aiResponse,
            'messages' => $messages,
        ]);
    }

    private function promptAgent(
        string $userName,
        string $recentNotes,
        string $prompt,
        ?string $personality = null,
        array $previousMessages = [],
    ): string {
        $agent = new BrainstormAgent(
            userName: $userName,
            recentNotes: $recentNotes,
            personality: $personality,
            previousMessages: $previousMessages,
        );

        try {
            return (string) $agent->prompt($prompt);
        } catch (\Exception $e) {
            Log::error('AI Agent failed', ['message' => $e->getMessage()]);
            return 'Maaf, AI sedang bermasalah: ' . $e->getMessage();
        }
    }

    public function show(BrainstormSession $brainstormSession): Response
    {
        $brainstormSession->load('note');

        return Inertia::render('Brainstorm/Show', ['session' => $brainstormSession]);
    }

    public function saveAsNote(Request $request, BrainstormSession $brainstormSession): JsonResponse
    {
        $user = auth()->user();

        $note = $user->notes()->create([
            'title' => 'Brainstorming-' . now()->format('Y-m-d'),
            'content' => '',
        ]);

        $brainstormSession->update(['note_id' => $note->id]);

        $cmd = sprintf(
            'php %s/artisan brainstorm:summarize %s > /dev/null 2>&1 &',
            base_path(),
            escapeshellarg($brainstormSession->uuid)
        );
        exec($cmd);

        return response()->json(['ok' => true, 'note_id' => $note->id]);
    }

    public function noteStatus(int $noteId): JsonResponse
    {
        $note = \App\Models\Note::find($noteId);
        if (!$note || $note->user_id !== auth()->id()) {
            return response()->json(['done' => true]);
        }
        return response()->json(['done' => !empty($note->content)]);
    }

    public function destroy(string $brainstormSession): RedirectResponse
    {
        $session = BrainstormSession::where('uuid', $brainstormSession)
            ->where('user_id', Auth::id())
            ->first();

        if (!$session) {
            Log::warning('Brainstorm delete failed - session not found', ['uuid' => $brainstormSession]);
            return Redirect::route('brainstorm.index');
        }

        $session->delete();
        Log::info('Brainstorm session deleted', ['uuid' => $brainstormSession]);

        return Redirect::route('brainstorm.index');
    }
}
