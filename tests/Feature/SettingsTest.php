<?php

declare(strict_types=1);

use Arkhe\Main\Support\ArkheNav;
use Arkhe\Watcher\Livewire\Settings as SettingsPage;
use Arkhe\Watcher\Models\WatcherSetting;
use Arkhe\Watcher\Support\Settings;
use Livewire\Livewire;

beforeEach(function (): void {
    Settings::flush();
});

it('returns no overrides when nothing has been saved', function (): void {
    expect(Settings::overrides())->toBe([]);
});

it('persists overrides and merges them into config on apply', function (): void {
    Settings::save([
        'enabled'        => false,
        'watchers'       => ['query' => false],
        'retention_days' => 30,
        'sampling'       => 0.5,
        'poll_interval'  => null,
        'ignored_key'    => 'dropped',
    ]);

    $row = WatcherSetting::find(1);
    expect($row)->not->toBeNull()
        ->and($row->data)->not->toHaveKey('ignored_key');

    // Fresh config, then apply the stored overrides over it.
    config(['watcher.enabled' => true, 'watcher.watchers' => ['query' => true, 'request' => true], 'watcher.retention_days' => 7]);
    Settings::flush();
    Settings::apply();

    expect(config('watcher.enabled'))->toBeFalse()
        ->and(config('watcher.watchers.query'))->toBeFalse()
        ->and(config('watcher.watchers.request'))->toBeTrue() // untouched key preserved
        ->and(config('watcher.retention_days'))->toBe(30);
});

it('saves settings from the Livewire page', function (): void {
    Livewire::test(SettingsPage::class)
        ->assertOk()
        ->set('enabled', false)
        ->set('watchers.cache', true)
        ->set('retention_days', 14)
        ->set('sampling', 0.25)
        ->call('save')
        ->assertHasNoErrors();

    $data = WatcherSetting::find(1)->data;

    expect($data['enabled'])->toBeFalse()
        ->and($data['retention_days'])->toBe(14)
        ->and($data['watchers']['cache'])->toBeTrue();
});

it('validates retention and sampling bounds', function (): void {
    Livewire::test(SettingsPage::class)
        ->set('retention_days', -5)
        ->set('sampling', 2)
        ->call('save')
        ->assertHasErrors(['retention_days', 'sampling']);
});

it('lists the Watcher settings entry inside the shared Réglages section', function (): void {
    // The watcher provider adds an item keyed `watcher` to the `settings` section.
    $settings = collect(ArkheNav::all())->firstWhere('key', 'settings')
        ?? ArkheNav::section('settings'); // created by the watcher provider if Main absent

    $keys = collect($settings->visibleItems(null))->pluck('key');

    expect($keys)->toContain('watcher');
});
