<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Models;

use Arkhe\Watcher\Support\EntryType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One recorded telemetry entry. Immutable by design — entries are inserted in
 * bulk by the {@see \Arkhe\Watcher\Support\Recorder} and only ever read or
 * pruned afterwards, so there is no `updated_at`.
 *
 * @property int $id
 * @property string $uuid
 * @property string $batch_id
 * @property string $type
 * @property string|null $family_hash
 * @property array<string, mixed> $content
 * @property \Illuminate\Support\Carbon|null $created_at
 */
class WatcherEntry extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'watcher_entries';

    protected $guarded = [];

    protected $casts = [
        'content'    => 'array',
        'created_at' => 'datetime',
    ];

    public function getConnectionName(): ?string
    {
        return config('watcher.connection') ?: parent::getConnectionName();
    }

    /**
     * Scope to a single entry type.
     */
    public function scopeOfType(Builder $query, EntryType|string $type): Builder
    {
        return $query->where('type', $type instanceof EntryType ? $type->value : $type);
    }

    /**
     * Scope to entries created within the last N minutes.
     */
    public function scopeWithinMinutes(Builder $query, int $minutes): Builder
    {
        return $query->where('created_at', '>=', now()->subMinutes($minutes));
    }

    /**
     * Read a dotted key out of the JSON `content` payload with a default.
     */
    public function data(string $key, mixed $default = null): mixed
    {
        return data_get($this->content, $key, $default);
    }
}
