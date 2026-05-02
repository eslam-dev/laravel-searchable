<?php

namespace EslamDev\SearchableColumns\Console;

use EslamDev\SearchableColumns\Jobs\RebuildSearchableColumnsJob;
use EslamDev\SearchableColumns\Traits\HasSearchableColumns;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class RebuildSearchableColumnsCommand extends Command
{
    protected $signature = 'searchable:rebuild 
                            {--model= : Fully qualified model class name to rebuild}
                            {--queue : Process via queue}
                            {--queue-name= : Specific queue name (default: from config)}';

    protected $description = 'Rebuild searchable columns for models';

    public function handle(): int
    {
        $models = $this->getModelsToRebuild();

        if (empty($models)) {
            $this->error('No models found with HasSearchableColumns trait.');
            return self::FAILURE;
        }

        $useQueue = $this->option('queue');
        $queueName = $this->option('queue-name') ?? config('laravel-searchable.queue', 'default');

        foreach ($models as $modelClass) {
            $this->info("Rebuilding searchable columns for: {$modelClass}");

            try {
                $this->rebuildModel($modelClass, $useQueue, $queueName);
            } catch (\Exception $e) {
                $this->error("Failed to rebuild {$modelClass}: {$e->getMessage()}");
                continue;
            }
        }

        $this->info('Searchable columns rebuild completed!');
        
        return self::SUCCESS;
    }

    protected function getModelsToRebuild(): array
    {
        if ($modelClass = $this->option('model')) {
            if (!class_exists($modelClass)) {
                $this->error("Model class {$modelClass} not found.");
                return [];
            }

            if (!$this->usesSearchableColumnsTrait($modelClass)) {
                $this->error("Model {$modelClass} does not use HasSearchableColumns trait.");
                return [];
            }

            return [$modelClass];
        }

        return $this->discoverModels();
    }

    protected function discoverModels(): array
    {
        $models = [];
        $modelsPath = app_path('Models');

        if (!is_dir($modelsPath)) {
            return $models;
        }

        $files = File::allFiles($modelsPath);

        foreach ($files as $file) {
            $class = $this->getClassFromFile($file);

            if ($class && $this->usesSearchableColumnsTrait($class)) {
                $models[] = $class;
            }
        }

        return $models;
    }

    protected function getClassFromFile($file): ?string
    {
        $namespace = 'App\\Models';
        $className = str_replace('.php', '', $file->getFilename());
        $class = $namespace.'\\'.$className;

        return class_exists($class) ? $class : null;
    }

    protected function usesSearchableColumnsTrait(string $class): bool
    {
        $traits = class_uses_recursive($class);
        return in_array(HasSearchableColumns::class, $traits);
    }

    protected function rebuildModel(string $modelClass, bool $useQueue, string $queueName): void
    {
        $chunkSize = config('laravel-searchable.chunk_size', 500);
        $model = new $modelClass;
        $totalCount = $model->count();

        if ($totalCount === 0) {
            $this->warn("  No records found for {$modelClass}");
            return;
        }

        $this->info("  Total records: {$totalCount}");

        $progressBar = $this->output->createProgressBar($totalCount);
        $progressBar->start();

        $model->chunk($chunkSize, function ($models) use ($useQueue, $queueName, $progressBar, $modelClass) {
            $ids = $models->pluck('id')->toArray();

            if ($useQueue) {
                RebuildSearchableColumnsJob::dispatch($modelClass, $ids)
                    ->onQueue($queueName);
            } else {
                foreach ($models as $model) {
                    try {
                        $model->updateSearchableColumns();
                        $model->saveQuietly();
                    } catch (\Exception $e) {
                        $this->error("\n  Failed to update record ID {$model->id}: {$e->getMessage()}");
                    }
                }
            }

            $progressBar->advance(count($models));
        });

        $progressBar->finish();
        $this->newLine();

        if ($useQueue) {
            $this->info("  Jobs dispatched to '{$queueName}' queue");
        } else {
            $this->info("  Completed synchronously");
        }
    }
}
