<?php

namespace EslamDev\SearchableColumns\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RebuildSearchableColumnsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    
    public int $timeout = 300;

    public function __construct(
        public string $modelClass,
        public array $modelIds
    ) {}

    public function handle(): void
    {
        if (!class_exists($this->modelClass)) {
            Log::error("Model class {$this->modelClass} not found for searchable columns rebuild");
            return;
        }

        try {
            $models = $this->modelClass::whereIn('id', $this->modelIds)->get();

            foreach ($models as $model) {
                try {
                    $model->updateSearchableColumns();
                    $model->saveQuietly();
                } catch (\Exception $e) {
                    Log::error("Failed to rebuild searchable columns for {$this->modelClass} ID {$model->id}: {$e->getMessage()}");
                }
            }
        } catch (\Exception $e) {
            Log::error("Failed to rebuild searchable columns batch for {$this->modelClass}: {$e->getMessage()}");
            throw $e;
        }
    }

    public function tags(): array
    {
        return ['laravel-searchable', 'rebuild', class_basename($this->modelClass)];
    }
}
