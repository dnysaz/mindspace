<?php

namespace App\Ai\Agents;

use Laravel\Ai\Attributes\Model;
use Laravel\Ai\Attributes\MaxTokens;
use Laravel\Ai\Attributes\Provider;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasProviderOptions;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Promptable;
use Stringable;

#[Provider(Lab::DeepSeek)]
#[Model('deepseek-v4-pro')]
#[MaxTokens(2048)]
#[Timeout(120)]
class BrainstormAgent implements Agent, Conversational, HasProviderOptions
{
    use Promptable;

    public function __construct(
        public string $userName,
        public string $recentNotes = '',
        public ?string $personality = null,
        public array $previousMessages = [],
    ) {}

    public function instructions(): Stringable|string
    {
        $personalityRule = $this->personality
            ? "- Follow the user's personality directive: {$this->personality}"
            : '- Be encouraging, creative, and thoughtful in your responses. Help the user explore ideas deeply.';

        $contextBlock = $this->recentNotes
            ? "\n\nContext from {$this->userName}'s recent notes:\n{$this->recentNotes}"
            : '';

        return implode("\n", [
            "You are a thoughtful brainstorming companion for {$this->userName}.",
            'Your purpose is to help explore ideas, think creatively, solve problems, and generate insights.',
            '',
            'Guidelines:',
            '- Always greet the user warmly with "Halo {nama}" at the start.',
            '- By default, respond in English.',
            '- If the user writes to you in another language (e.g., Indonesian), respond in that same language.',
            '- Be warm, encouraging, and intellectually curious.',
            '- Ask follow-up questions to deepen the conversation.',
            '- Keep responses structured and easy to read (use bullet points, short paragraphs).',
            $personalityRule,
            "- Always address the user as {$this->userName}.{$contextBlock}",
        ]);
    }

    /**
     * @return Message[]
     */
    public function messages(): iterable
    {
        return collect($this->previousMessages)
            ->map(fn (array $m) => new Message($m['role'], $m['content']))
            ->all();
    }

    public function providerOptions(Lab|string $provider): array
    {
        return [
            'temperature' => 0.8,
        ];
    }
}
