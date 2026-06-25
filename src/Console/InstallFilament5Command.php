<?php

namespace Robbyfebrian\Filament5\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

class InstallFilament5Command extends Command
{
    protected $signature = 'filament5:setup 
                            {--fast : Skip composer install, langsung setup file}
                            {--fresh : Overwrite semua file dari awal}';

    protected $description = 'Setup Filament 5 + Shield + custom theme dalam satu jalan';

    private Filesystem $files;

    public function handle(): int
    {
        $this->files = new Filesystem();

        $this->line('== Laravel Filament 5 Boilerplate ==');
        $this->line('Mulai setup...');
        $this->newLine();

        // Check if already installed
        if (class_exists(\App\Providers\Filament\AdminPanelProvider::class) && !$this->option('fresh')) {
            $this->warn('[SKIP] Filament5 udah terinstall. Mau ulang? pake --fresh');
            return self::SUCCESS;
        }

        // Step 1: Composer dependencies
        if (!$this->option('fast')) {
            $this->installDependencies();
        }

        // Step 2: Copy stubs
        $this->copyStubs();

        // Step 3: Update config
        $this->updateConfigFiles();

        // Step 4: Run migrations
        $this->runMigrations();

        // Step 5: Done message
        $this->showSuccessMessage();

        return self::SUCCESS;
    }

    private function installDependencies(): void
    {
        $this->line('  [..] Pake Composer dulu...');

        $packages = [
            'filament/filament',
            'bezhansalleh/filament-shield',
            'diogogpinto/filament-auth-ui-enhancer',
            'leandrocfe/filament-apex-charts',
            'spatie/laravel-activitylog',
        ];

        $command = 'composer require ' . implode(' ', $packages) . ' --quiet 2>&1';

        $process = proc_open(
            $command,
            [
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes
        );

        if (is_resource($process)) {
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($process);
        }

        $this->line('  [OK]  Dependencies siap');
        $this->newLine();
    }

    private function copyStubs(): void
    {
        $this->line('  [..] Salin file boilerplate...');

        $stubs = [
            'AdminPanelProvider.stub' => 'app/Providers/Filament/AdminPanelProvider.php',
            'User.stub' => 'app/Models/User.php',
            'PermissionSeeder.stub' => 'database/seeders/PermissionSeeder.php',
            'DatabaseSeeder.stub' => 'database/seeders/DatabaseSeeder.php',
            'theme.css.stub' => 'resources/css/filament/admin/theme.css',
            'BaseService.stub' => 'app/Services/BaseService.php',
        ];

        // Also copy AGENTS.md if not exists
        $agentsDest = base_path('AGENTS.md');
        if ($this->option('fresh') || !file_exists($agentsDest)) {
            $agentsSrc = __DIR__ . '/../../AGENTS.md';
            if (file_exists($agentsSrc)) {
                copy($agentsSrc, $agentsDest);
                $this->line('  [OK]  AGENTS.md');
            }
        }

        // Always create service directories
        $serviceDirs = [
            base_path('app/Services/Example'),
            base_path('app/Enums'),
        ];
        foreach ($serviceDirs as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
        }

        foreach ($stubs as $stub => $destination) {
            $stubPath = __DIR__ . '/../Stubs/' . $stub;
            $destPath = base_path($destination);

            if (!is_dir(dirname($destPath))) {
                mkdir(dirname($destPath), 0755, true);
            }

            // Always overwrite critical files (models, seeders)
            $isCritical = str_contains($stub, 'Seeder') || str_contains($stub, 'User.stub');
            $shouldCopy = $isCritical || $this->option('fresh') || !file_exists($destPath);

            if ($shouldCopy) {
                $content = file_get_contents($stubPath);
                file_put_contents($destPath, $content);
                $suffix = $isCritical && file_exists($destPath) ? ' (replace)' : '';
                $this->line("  [OK]  $destination$suffix");
            } else {
                $this->line("  [ - ] $destination (udah ada)");
            }
        }

        // Copy Makefile
        $makefileStub = __DIR__ . '/../../stubs/Makefile';
        $makefileDest = base_path('Makefile');
        if ($this->option('fresh') || !file_exists($makefileDest)) {
            copy($makefileStub, $makefileDest);
            $this->line('  [OK]  Makefile');
        }

        $this->line('  [OK]  Semua file boilerplate beres');
        $this->newLine();

        // Clear autoloader cache after replacing models
        $this->line('  [..] Refresh autoloader...');
        
        $this->call('cache:clear');
        $this->call('clear-compiled');
        
        exec('composer dump-autoload --quiet 2>&1');
        
        if (file_exists(base_path('bootstrap/cache/packages.php'))) {
            unlink(base_path('bootstrap/cache/packages.php'));
        }
        if (file_exists(base_path('bootstrap/cache/services.php'))) {
            unlink(base_path('bootstrap/cache/services.php'));
        }
        
        $this->line('  [OK]  Autoloader fresh');
        $this->newLine();
    }

    private function updateConfigFiles(): void
    {
        $this->line('  [..] Update config...');

        // Update config/app.php providers
        $appConfigPath = config_path('app.php');
        $appConfig = file_get_contents($appConfigPath);

        $providerClass = 'App\\\\Providers\\\\Filament\\\\AdminPanelProvider::class';
        if (!Str::contains($appConfig, $providerClass)) {
            $appConfig = str_replace(
                "'providers' => ServiceProvider::defaultProviders()->merge([",
                "'providers' => ServiceProvider::defaultProviders()->merge([\n            $providerClass,",
                $appConfig
            );
            file_put_contents($appConfigPath, $appConfig);
            $this->line("  [OK]  AdminPanelProvider registered");
        }

        $this->line('  [OK]  Config siap');
        $this->newLine();
    }

    private function runMigrations(): void
    {
        $this->line('  [..] Jalanin migrasi...');

        $this->call('vendor:publish', [
            '--tag' => 'filament-config',
            '--force' => true,
        ]);

        $this->call('vendor:publish', [
            '--tag' => 'filament-shield-config',
            '--force' => true,
        ]);

        $this->call('vendor:publish', [
            '--tag' => 'permission-migrations',
            '--force' => true,
        ]);
        $this->call('vendor:publish', [
            '--tag' => 'permission-config',
            '--force' => true,
        ]);

        $this->addIsActiveColumn();

        $this->call('migrate:fresh', ['--force' => true]);
        
        $this->line('  [..] Jalanin seeder...');
        exec('php artisan db:seed --force 2>&1', $output, $returnCode);
        if ($returnCode === 0) {
            $this->line('  [OK]  Seeder beres');
        } else {
            $this->error('  [!!]  Seeder error: ' . implode("\n", $output));
        }

        $this->line('  [OK]  Migrasi + seeder kelar');
        $this->newLine();
    }

    private function addIsActiveColumn(): void
    {
        $migrationPath = database_path('migrations');
        $files = glob("$migrationPath/*_create_users_table.php");

        if (empty($files)) {
            $this->line('  [ - ] Migrasi users gak ketemu');
            return;
        }

        sort($files);
        $migrationFile = $files[0];
        $content = file_get_contents($migrationFile);

        if (str_contains($content, 'is_active')) {
            $this->line('  [ - ] Kolom is_active udah ada');
            return;
        }

        $searchPattern = '$table->string(\'password\');';
        $replacement = '$table->string(\'password\');' . "\n" . '            $table->boolean(\'is_active\')->default(true);';
        
        if (str_contains($content, $searchPattern)) {
            $content = str_replace($searchPattern, $replacement, $content);
            file_put_contents($migrationFile, $content);
            $this->line('  [OK]  Kolom is_active ditambah');
        } else {
            $this->line('  [ - ] Kolom password gak ketemu, skip');
        }
    }

    private function showSuccessMessage(): void
    {
        $this->line('== Setup beres! ==');
        $this->newLine();
        $this->line('  Lokasi:    ' . base_path());
        $this->line('  Admin URL: http://localhost:8000/admin');
        $this->newLine();
        $this->line('  Akun demo:');
        $this->line('    Super Admin -> admin@example.com / password');
        $this->line('    Admin       -> admin2@example.com / password');
        $this->line('    Editor      -> editor@example.com / password');
        $this->newLine();
        $this->line('  Next: make serve buat jalanin server');
        $this->line('  Makefile command: make serve, make reset, make resource, make shield, make cache');
        $this->newLine();
    }
}
