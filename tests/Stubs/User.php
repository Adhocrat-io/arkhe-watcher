<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Tests\Stubs;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * Minimal user stub. Mirrors the parts of Arkhè Main's HasBackendProfile the
 * watcher relies on (HasRoles + isArkheRoot) without pulling the whole trait.
 */
class User extends Authenticatable
{
    use HasRoles;

    protected $table = 'users';

    protected $guarded = [];

    public function isArkheRoot(): bool
    {
        return $this->hasRole((string) config('arkhe.roles.root', 'root'));
    }
}
