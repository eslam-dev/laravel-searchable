<?php

namespace EslamDev\SearchableColumns;

use EslamDev\SearchableColumns\Console\RebuildSearchableColumnsCommand;
use EslamDev\SearchableColumns\Services\TextCleaner;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\ServiceProvider;

class SearchableColumnsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/laravel-searchable.php',
            'laravel-searchable'
        );

        $this->app->singleton(TextCleaner::class, function ($app) {
            return new TextCleaner($app['config']->get('laravel-searchable'));
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/laravel-searchable.php' => config_path('laravel-searchable.php'),
            ], 'laravel-searchable-config');

            $this->commands([
                RebuildSearchableColumnsCommand::class,
            ]);
        }

        $this->registerBlueprintMacro();
    }

    protected function registerBlueprintMacro(): void
    {
        Blueprint::macro('searchableColumn', function (string $column, bool $fulltext = true) {
            $this->longText($column)->nullable();

            if ($fulltext && config('laravel-searchable.enable_fulltext', true)) {
                $this->fullText($column);
            }

            return $this;
        });
    }
}
