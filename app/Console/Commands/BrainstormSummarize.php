<?php

namespace App\Console\Commands;

use App\Ai\Agents\BrainstormAgent;
use App\Models\BrainstormSession;
use Illuminate\Console\Command;

class BrainstormSummarize extends Command
{
    protected $signature = 'brainstorm:summarize {uuid}';
    protected $description = 'Summarize a brainstorm session into a note';

    public function handle(): int
    {
        $session = BrainstormSession::where('uuid', $this->argument('uuid'))->first();
        if (!$session || !$session->note_id) {
            $this->error('Session or note not found');
            return 1;
        }

        $note = $session->note;
        $user = $session->user;

        $conversation = collect($session->messages ?? [])
            ->take(-6)
            ->map(fn ($m) => strtoupper($m['role']) . ": " . $m['content'])
            ->implode("\n\n");

        $summary = (new BrainstormAgent(
            userName: $user->name,
            recentNotes: '',
            personality: 'Summarizer',
        ))->prompt("Output a structured analysis of this conversation using SWOT and 5W1H. Concise, plain text, no markdown:\n\n" . $conversation);

        $note->update(['content' => (string) $summary]);

        $this->info('Summarized successfully');
        return 0;
    }
}
