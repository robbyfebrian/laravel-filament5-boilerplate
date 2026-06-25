<?php

namespace Robbyfebrian\Filament5;

use Illuminate\Support\ServiceProvider;
use Robbyfebrian\Filament5\Console\InstallFilament5Command;

class Filament5ServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/filament5.php',
            'filament5'
        );
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallFilament5Command::class,
            ]);

            $this->publishes([
                __DIR__.'/Stubs' => base_path('stubs/filament5'),
            ], 'filament5-stubs');

            $this->publishes([
                __DIR__.'/../stubs/Makefile' => base_path('Makefile'),
            ], 'filament5-makefile');
        }
    }
}
