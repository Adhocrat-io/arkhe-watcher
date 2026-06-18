<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Tests;

use Arkhe\Watcher\ArkheWatcherServiceProvider;
use Arkhe\Watcher\Tests\Stubs\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Schema;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Spatie\Permission\PermissionServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpDatabase();
    }

    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return array_values(array_filter([
            LivewireServiceProvider::class,
            // Flux registers the <flux:*> Blade components the dashboard views use.
            class_exists(\Flux\FluxServiceProvider::class) ? \Flux\FluxServiceProvider::class : null,
            PermissionServiceProvider::class,
            ArkheWatcherServiceProvider::class,
        ]));
    }

    protected function defineEnvironment($app): void
    {
        /** @var Application $app */
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver'   => 'sqlite',
            'database' => ':memory:',
            'prefix'   => '',
        ]);

        $app['config']->set('auth.providers.users.model', User::class);

        // Arkhè Main config the package reads for mount-point + layout. Set here
        // so the engine tests don't need the full Arkhè Main provider stack.
        $app['config']->set('arkhe.admin.prefix', 'administration');
        $app['config']->set('arkhe.admin.layout', 'arkhe-watcher::test-layout');
        $app['config']->set('arkhe.roles.root', 'root');
        $app['config']->set('arkhe.roles.administrator', 'administrateur');

        $app['config']->set('watcher.sampling', 1.0);
        $app['config']->set('watcher.watchers.cache', true);

        // Stand-ins for Arkhè Main's middleware aliases + login route.
        $app['router']->aliasMiddleware('arkhe.backend', \Arkhe\Watcher\Tests\Stubs\Passthrough::class);
        $app['router']->get('/login', fn () => 'login')->name('login');
    }

    protected function setUpDatabase(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->unique();
            $table->string('password')->nullable();
            $table->timestamps();
        });

        $this->setUpSpatiePermissionTables();

        Schema::create('watcher_entries', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->uuid('uuid')->unique();
            $table->uuid('batch_id')->index();
            $table->string('type', 32);
            $table->string('family_hash', 64)->nullable()->index();
            $table->longText('content');
            $table->timestamp('created_at')->nullable();
            $table->index(['type', 'created_at']);
        });

        Schema::create('watcher_settings', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->longText('data');
            $table->timestamps();
        });
    }

    protected function setUpSpatiePermissionTables(): void
    {
        Schema::create('permissions', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
            $table->unique(['name', 'guard_name']);
        });

        Schema::create('roles', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
            $table->unique(['name', 'guard_name']);
        });

        Schema::create('model_has_permissions', function (Blueprint $table): void {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type'], 'mhp_model_index');
            $table->foreign('permission_id')->references('id')->on('permissions')->onDelete('cascade');
            $table->primary(['permission_id', 'model_id', 'model_type'], 'mhp_primary');
        });

        Schema::create('model_has_roles', function (Blueprint $table): void {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type'], 'mhr_model_index');
            $table->foreign('role_id')->references('id')->on('roles')->onDelete('cascade');
            $table->primary(['role_id', 'model_id', 'model_type'], 'mhr_primary');
        });

        Schema::create('role_has_permissions', function (Blueprint $table): void {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
            $table->foreign('permission_id')->references('id')->on('permissions')->onDelete('cascade');
            $table->foreign('role_id')->references('id')->on('roles')->onDelete('cascade');
            $table->primary(['permission_id', 'role_id'], 'rhp_primary');
        });
    }
}
