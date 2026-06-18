<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The single row (id = 1) holding dashboard-edited setting overrides as JSON.
 *
 * @property int $id
 * @property array<string, mixed> $data
 */
class WatcherSetting extends Model
{
    public $incrementing = false;

    protected $keyType = 'int';

    protected $table = 'watcher_settings';

    protected $guarded = [];

    protected $casts = [
        'data' => 'array',
    ];

    public function getConnectionName(): ?string
    {
        return config('watcher.connection') ?: parent::getConnectionName();
    }
}
