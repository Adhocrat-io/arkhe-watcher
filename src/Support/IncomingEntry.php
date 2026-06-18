<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Support;

use Illuminate\Support\Str;

/**
 * A telemetry entry in transit — created by a watcher, buffered by the
 * {@see Recorder}, and turned into a row at flush time. Holds the raw payload
 * plus the few promoted columns the schema indexes (type, family_hash).
 */
final class IncomingEntry
{
    public string $uuid;

    public ?string $familyHash = null;

    /**
     * @param  array<string, mixed>  $content
     */
    private function __construct(
        public EntryType $type,
        public array $content,
    ) {
        $this->uuid = (string) Str::uuid();
    }

    /**
     * @param  array<string, mixed>  $content
     */
    public static function make(EntryType $type, array $content): self
    {
        return new self($type, $content);
    }

    /**
     * Set the grouping fingerprint (used to collapse repeated exceptions).
     */
    public function withFamilyHash(string $hash): self
    {
        $this->familyHash = $hash;

        return $this;
    }

    /**
     * Merge extra keys into the content payload.
     *
     * @param  array<string, mixed>  $content
     */
    public function merge(array $content): self
    {
        $this->content = array_merge($this->content, $content);

        return $this;
    }

    /**
     * Materialise the database row for this entry under the given batch.
     *
     * @return array<string, mixed>
     */
    public function toRow(string $batchId, string $now): array
    {
        return [
            'uuid'        => $this->uuid,
            'batch_id'    => $batchId,
            'type'        => $this->type->value,
            'family_hash' => $this->familyHash,
            'content'     => json_encode($this->content, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR),
            'created_at'  => $now,
        ];
    }
}
