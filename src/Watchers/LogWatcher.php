<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Watchers;

use Arkhe\Watcher\Support\EntryType;
use Arkhe\Watcher\Support\IncomingEntry;
use Arkhe\Watcher\Watch;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Log\Events\MessageLogged;

class LogWatcher extends Watcher
{
    public function type(): EntryType
    {
        return EntryType::Log;
    }

    public function register(Application $app): void
    {
        $app['events']->listen(MessageLogged::class, function (MessageLogged $event): void {
            // Reported exceptions are owned by the ExceptionWatcher.
            if (isset($event->context['exception'])) {
                return;
            }

            $this->record($event);
        });
    }

    private function record(MessageLogged $event): void
    {
        $payload = [
            'level'   => $event->level,
            'message' => $this->trim($event->message, 5000),
            'context' => $this->safeContext($event->context),
        ];

        // Stack trace pour les niveaux où il y a quelque chose à diagnostiquer.
        // INFO / DEBUG / NOTICE n'en ont jamais besoin et la trace polluerait
        // chaque entrée. WARNING / ERROR / CRITICAL / ALERT / EMERGENCY oui :
        // l'utilisateur veut savoir d'où vient l'appel pour pouvoir le coller
        // dans une IA externe via le bouton « Copy as markdown ».
        if (in_array($event->level, ['warning', 'error', 'critical', 'alert', 'emergency'], true)) {
            $payload['trace'] = $this->captureTrace();
        }

        Watch::record(IncomingEntry::make(EntryType::Log, $payload));
    }

    /**
     * Strip non-serialisable values from the log context before storage.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function safeContext(array $context): array
    {
        return array_map(static function (mixed $value): mixed {
            if (is_scalar($value) || $value === null || is_array($value)) {
                return $value;
            }

            return is_object($value) ? $value::class : gettype($value);
        }, $context);
    }

    /**
     * Stack trace courte au moment de l'appel `Log::warning()`/error/etc.
     *
     * On retire les frames internes Laravel (Log\Logger, Events\Dispatcher,
     * Translator) jusqu'au premier appelant applicatif — c'est cette frame
     * qui intéresse l'utilisateur. Limité à 30 frames pour rester lisible
     * dans la modale et tenir dans la table `watcher_entries.content`.
     *
     * @return list<array{file: ?string, line: ?int, class: ?string, type: ?string, function: ?string}>
     */
    private function captureTrace(): array
    {
        $frames = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 50);

        $skipNamespaces = [
            'Arkhe\\Watcher\\',
            'Illuminate\\Log\\',
            'Illuminate\\Events\\',
            'Illuminate\\Translation\\',
        ];

        $cleaned = [];
        foreach ($frames as $frame) {
            $class = (string) ($frame['class'] ?? '');
            $skip = false;
            foreach ($skipNamespaces as $prefix) {
                if (str_starts_with($class, $prefix)) {
                    $skip = true;
                    break;
                }
            }
            if ($skip) {
                continue;
            }

            $cleaned[] = [
                'file' => $frame['file'] ?? null,
                'line' => $frame['line'] ?? null,
                'class' => $frame['class'] ?? null,
                'type' => $frame['type'] ?? null,
                'function' => $frame['function'] ?? null,
            ];

            if (count($cleaned) >= 30) {
                break;
            }
        }

        return $cleaned;
    }
}
