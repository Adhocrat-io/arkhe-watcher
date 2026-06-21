<?php

declare(strict_types=1);

use Arkhe\Main\Support\ArkheNav;
use Arkhe\Watcher\Tests\Stubs\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

it('registers a dedicated Watcher section with all dashboard pages', function (): void {
    $section = collect(ArkheNav::all())->firstWhere('key', 'watcher');

    expect($section)->not->toBeNull()
        ->and(collect($section->visibleItems(null))->pluck('key'))->toHaveCount(10)
        ->and(collect($section->visibleItems(null))->pluck('key'))->toContain('overview', 'requests', 'issues', 'mail');
});

it('shows the Watcher menu to an Arkhè root and hides it from others', function (): void {
    Role::findOrCreate('root');
    $root = User::create(['email' => 'root@w.test']);
    $root->assignRole('root');

    $nobody = User::create(['email' => 'nobody@w.test']);

    expect(collect(ArkheNav::sectionsFor($root))->pluck('key'))->toContain('watcher')
        ->and(collect(ArkheNav::sectionsFor($nobody))->pluck('key'))->not->toContain('watcher');
});

it('shows the Watcher menu to a holder of the view-watcher permission', function (): void {
    Permission::findOrCreate('view-watcher');
    $user = User::create(['email' => 'watcher@w.test']);
    $user->givePermissionTo('view-watcher');

    expect(collect(ArkheNav::sectionsFor($user))->pluck('key'))->toContain('watcher');
});
