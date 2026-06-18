<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

use function Laravel\Prompts\confirm;

class InstallCommand extends Command
{
    protected $signature = 'arkhe:watcher:install';

    protected $description = 'Install Arkhè Watcher: publish config & migrations, migrate, and grant dashboard access.';

    public function handle(): int
    {
        $this->components->info('Installation d’Arkhè Watcher');

        if (confirm('Publier la configuration ?', default: true)) {
            $this->call('vendor:publish', ['--tag' => 'arkhe-watcher-config']);
        }

        if (confirm('Publier les migrations ?', default: true)) {
            $this->call('vendor:publish', ['--tag' => 'arkhe-watcher-migrations']);
        }

        if (confirm('Exécuter les migrations maintenant ?', default: true)) {
            $this->call('migrate');
        }

        if (! Schema::hasTable('watcher_entries')) {
            $this->components->error('La table watcher_entries est absente. Publiez puis exécutez les migrations avant de continuer.');

            return self::FAILURE;
        }

        if (confirm('Configurer Tailwind pour scanner les vues du Watcher (app.css) ?', default: true)) {
            $this->installTailwindSource();
        }

        if (confirm('Créer la permission d’accès au Watcher et l’attribuer à root/administrateur ?', default: true)) {
            $this->seedPermission();
        }

        // The "Watcher" menu is contributed to Arkhè Main's shared sidebar
        // registry automatically at boot — nothing to patch here, as long as the
        // host renders @include('arkhe::partials.sidebar-items') (Arkhè Main's
        // own installer wires that in).
        $this->components->info('Le menu « Watcher » apparaît automatiquement dans la sidebar Arkhè (via le registre de navigation).');

        $prefix = trim((string) config('arkhe.admin.prefix', 'administration'), '/')
            .'/'.trim((string) config('watcher.path', 'watcher'), '/');

        $this->components->info('Watcher disponible sur '.url($prefix));
        $this->components->info('Installation terminée.');

        return self::SUCCESS;
    }

    /**
     * Seed the `view-watcher` permission and grant it to the Arkhè root and
     * administrator roles, so the dashboard is reachable out of the box.
     */
    private function seedPermission(): void
    {
        if (! class_exists(\Spatie\Permission\Models\Permission::class) || ! Schema::hasTable('permissions')) {
            $this->components->warn('spatie/laravel-permission introuvable — permission non créée.');

            return;
        }

        $name = (string) config('watcher.permission', 'view-watcher');

        $permission = \Spatie\Permission\Models\Permission::findOrCreate($name);

        foreach ([
            (string) config('arkhe.roles.root', 'root'),
            (string) config('arkhe.roles.administrator', 'administrateur'),
        ] as $roleName) {
            $role = \Spatie\Permission\Models\Role::query()->where('name', $roleName)->first();
            $role?->givePermissionTo($permission);
        }

        $this->components->info("Permission « {$name} » créée et attribuée.");
    }

    /**
     * Add `@source` to the host's Tailwind v4 app.css so the build scans the
     * package's Blade views. Falls back to a printed instruction otherwise.
     */
    private function installTailwindSource(): void
    {
        $css = resource_path('css/app.css');

        $snippet = "@source '../../vendor/adhocrat-io/arkhe-watcher/resources/views/**/*.blade.php';";

        if (! is_file($css) || ! is_writable($css)) {
            $this->components->warn("Ajoutez manuellement à votre app.css :\n    ".$snippet);

            return;
        }

        $content = (string) file_get_contents($css);

        if (str_contains($content, 'arkhe-watcher/resources/views')) {
            $this->components->info('app.css déjà à jour.');

            return;
        }

        if (preg_match('/^@source\s+[^;]+;[\t ]*$/m', $content) === 1) {
            $content = preg_replace('/(^@source\s+[^;]+;[\t ]*$)/m', "$1\n".$snippet, $content, 1);
        } elseif (preg_match('/^@import\s+["\']tailwindcss["\'][^;]*;[\t ]*$/m', $content) === 1) {
            $content = preg_replace('/(^@import\s+["\']tailwindcss["\'][^;]*;[\t ]*$)/m', "$1\n\n".$snippet, (string) $content, 1);
        } else {
            $this->components->warn("Aucun ancrage Tailwind trouvé. Ajoutez manuellement :\n    ".$snippet);

            return;
        }

        if (file_put_contents($css, (string) $content) === false) {
            $this->components->warn("Écriture impossible : {$css}.");

            return;
        }

        $this->components->info("app.css mis à jour : {$css}.");
    }
}
