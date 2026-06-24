<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Support;

use Arkhe\Watcher\Models\WatcherEntry;
use Arkhe\Watcher\Watch;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Sérialise une `WatcherEntry` en markdown lisible pour collage dans une IA
 * externe — métadonnées + chaque champ `content`, avec :
 *   - les stack traces formatées en code fence `text` (un frame par ligne)
 *   - les arrays en code fence `json`
 *   - les textes multi-lignes en code fence brut
 *   - pour les `request` : la liste des queries du même batch_id
 *
 * Centralisé ici plutôt qu'en blade pour que le composant Livewire puisse
 * le servir au front via `$wire.currentEntryMarkdown()` au moment du clic
 * (Flux UI gère `<flux:modal>` comme un portail et le morph Livewire ne
 * met pas à jour le `data-` du wrapper Alpine — il faut donc demander le
 * markdown à la demande, sur la valeur server-side fraîche).
 */
final class EntryMarkdown
{
    public static function forEntry(?WatcherEntry $entry): string
    {
        if ($entry === null) {
            return '';
        }

        $lines = collect([
            '# '.__('arkhe-watcher::watcher.detail.title'),
            '',
            '- **'.__('Type').'**: `'.$entry->type.'`',
            '- **'.__('Created at').'**: `'.$entry->created_at?->format('Y-m-d H:i:s').'`',
            '- **UUID**: `'.$entry->uuid.'`',
            '',
        ]);

        foreach ((array) $entry->content as $key => $value) {
            $label = Str::headline((string) $key);
            $lines->push('## '.$label);
            self::renderValue($lines, $key, $value);
            $lines->push('');
        }

        if ($entry->type === 'request' && $entry->batch_id !== null) {
            $queries = Watch::withoutRecording(
                fn (): Collection => WatcherEntry::query()
                    ->where('batch_id', $entry->batch_id)
                    ->ofType(EntryType::Query)
                    ->orderBy('id')
                    ->get()
            );

            if ($queries->isNotEmpty()) {
                $total = round((float) $queries->sum(fn (WatcherEntry $q): float => (float) ($q->content['time'] ?? 0)), 2);
                $lines->push('## '.__('arkhe-watcher::watcher.detail.queries_heading', [
                    'count' => $queries->count(),
                    'total' => $total,
                ]));
                $lines->push('');

                foreach ($queries as $query) {
                    $time = (float) ($query->content['time'] ?? 0);
                    $slow = ! empty($query->content['slow']);
                    $sql = (string) ($query->content['normalized'] ?? $query->content['sql'] ?? '?');
                    $conn = (string) ($query->content['connection'] ?? 'default');

                    $lines->push('- **'.$time.' ms**'.($slow ? ' ⚠' : '').' on `'.$conn.'`');
                    $lines->push('  ```sql');
                    $lines->push('  '.$sql);
                    $lines->push('  ```');
                }
                $lines->push('');
            }
        }

        return $lines->implode("\n");
    }

    /**
     * @param  Collection<int, string>  $lines
     */
    private static function renderValue(Collection $lines, string $key, mixed $value): void
    {
        if (is_array($value) && $key === 'trace') {
            $lines->push('```text');
            foreach ($value as $frame) {
                if (is_array($frame)) {
                    $frameLine = ($frame['file'] ?? '?').':'.($frame['line'] ?? '?');
                    if (! empty($frame['function'])) {
                        $frameLine .= ' — '.($frame['class'] ?? '').($frame['type'] ?? '').$frame['function'].'()';
                    }
                    $lines->push($frameLine);
                } else {
                    $lines->push((string) $frame);
                }
            }
            $lines->push('```');

            return;
        }

        if (is_array($value)) {
            $lines->push('```json');
            $lines->push((string) json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            $lines->push('```');

            return;
        }

        if (is_bool($value)) {
            $lines->push('`'.($value ? 'true' : 'false').'`');

            return;
        }

        if ($value === null || $value === '') {
            $lines->push('_—_');

            return;
        }

        if (Str::contains((string) $value, ["\n", '<', '{', '['])) {
            $lines->push('```');
            $lines->push((string) $value);
            $lines->push('```');

            return;
        }

        $lines->push('`'.$value.'`');
    }
}
