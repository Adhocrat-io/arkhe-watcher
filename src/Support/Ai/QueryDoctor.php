<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Support\Ai;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * AI-powered diagnosis of a query-health issue — reproducing
 * wilfridterry/cardinal's "AI fix suggestions". Given a normalised query plus
 * the detected problem (slow / N+1 / missing index), it asks Claude for a root
 * cause and a concrete fix (eager-loading change, or a ready-to-run Laravel
 * migration for a missing index).
 *
 * Opt-in: disabled unless `watcher.ai.enabled` is true and an API key is set.
 * Calls the Anthropic Messages API through Laravel's HTTP client so the package
 * adds no hard dependency on the Anthropic SDK; consumers who already use it can
 * swap this out. Defaults to the latest Claude model (`claude-opus-4-8`).
 */
final class QueryDoctor
{
    public function enabled(): bool
    {
        return (bool) config('watcher.ai.enabled', false)
            && (string) config('watcher.ai.api_key') !== '';
    }

    /**
     * Return a Markdown diagnosis + fix for the given issue/query payload.
     *
     * @param  array<string, mixed>  $payload  the `content` of an issue or query entry
     */
    public function analyze(array $payload): string
    {
        if (! $this->enabled()) {
            throw new RuntimeException('AI analysis is disabled. Set watcher.ai.enabled and watcher.ai.api_key.');
        }

        $response = Http::withHeaders([
            'x-api-key'         => (string) config('watcher.ai.api_key'),
            'anthropic-version' => '2023-06-01',
            'content-type'      => 'application/json',
        ])
            ->timeout((int) config('watcher.ai.timeout', 60))
            ->post('https://api.anthropic.com/v1/messages', [
                'model'      => (string) config('watcher.ai.model', 'claude-opus-4-8'),
                'max_tokens' => (int) config('watcher.ai.max_tokens', 2000),
                'system'     => $this->systemPrompt(),
                'messages'   => [
                    ['role' => 'user', 'content' => $this->userPrompt($payload)],
                ],
            ]);

        if ($response->failed()) {
            $message = (string) $response->json('error.message', 'HTTP '.$response->status());

            throw new RuntimeException('Anthropic API error: '.$message);
        }

        $text = collect((array) $response->json('content', []))
            ->filter(static fn ($block): bool => ($block['type'] ?? null) === 'text')
            ->map(static fn ($block): string => (string) ($block['text'] ?? ''))
            ->implode("\n");

        return trim($text) !== '' ? trim($text) : 'No suggestion returned.';
    }

    private function systemPrompt(): string
    {
        return <<<'PROMPT'
        You are a senior Laravel and SQL performance engineer reviewing a query-health issue
        surfaced by an in-app monitor. Be concise and concrete. Respond in GitHub-flavoured
        Markdown with up to three short sections: **Diagnosis** (the likely root cause),
        **Fix** (the change to make), and — only when relevant — **Migration** (a ready-to-run
        Laravel migration for a missing index, or the Eloquent eager-loading change for an N+1).
        Prefer real Laravel idioms (`with()`, `$table->index()`). Do not invent table or column
        names beyond what is given. If information is insufficient, say what to check.
        PROMPT;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function userPrompt(array $payload): string
    {
        $lines = [];
        $kind = $payload['kind'] ?? 'slow_query';
        $lines[] = 'Issue type: '.$kind;

        foreach (['table', 'column', 'count', 'time', 'time_total', 'connection'] as $key) {
            if (isset($payload[$key]) && $payload[$key] !== null && $payload[$key] !== '') {
                $lines[] = ucfirst(str_replace('_', ' ', $key)).': '.$payload[$key];
            }
        }

        $sql = (string) ($payload['normalized'] ?? $payload['sql'] ?? '');
        $lines[] = "Normalised query:\n".$sql;

        return implode("\n", $lines);
    }
}
