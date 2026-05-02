<?php

namespace EslamDev\SearchableColumns\Traits;

use EslamDev\SearchableColumns\Exceptions\InvalidSearchableColumnException;
use EslamDev\SearchableColumns\Services\TextCleaner;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

trait HasSearchableColumns
{
    protected static function bootHasSearchableColumns(): void
    {
        static::saving(function (Model $model) {
            $model->updateSearchableColumns();
        });
    }

    public function updateSearchableColumns(): void
    {
        if (!$this->hasSearchableColumns()) {
            return;
        }

        $textCleaner = app(TextCleaner::class);
        $searchableColumns = $this->getSearchableColumnsConfig();

        foreach ($searchableColumns as $column => $config) {
            $config = $this->normalizeSearchableColumnConfig($config);
            
            $this->validateSearchableColumn($column);
            
            $sourceValues = $this->extractSourceValues($config['sources']);
            
            if (empty(array_filter($sourceValues))) {
                $this->setAttribute($column, null);
                continue;
            }
            
            $combinedText = $textCleaner->combineFields(
                $sourceValues,
                $config['separator']
            );
            
            $cleanedText = $textCleaner->clean($combinedText, array_merge(
                $this->getSearchableCleaningRules(),
                [
                    'extract_translations' => $config['extract_translations'],
                ]
            ));
            
            $this->setAttribute($column, $cleanedText);
        }
    }

    protected function extractSourceValues(array $sources): array
    {
        $values = [];
        
        foreach ($sources as $source) {
            $value = $this->getValueFromSource($source);
            
            if ($value !== null) {
                $values[] = $value;
            }
        }
        
        return $values;
    }

    protected function getValueFromSource(string $source): mixed
    {
        if (str_contains($source, '.')) {
            return $this->getValueFromRelation($source);
        }
        
        $value = $this->getAttribute($source);
        
        if (is_array($value) && $this->isTranslatableAttribute($source)) {
            return $value;
        }
        
        return $value;
    }

    protected function getValueFromRelation(string $source): mixed
    {
        $parts = explode('.', $source);
        $relationName = array_shift($parts);
        
        if ($relationName === '*' || str_contains($relationName, '*')) {
            return $this->getValuesFromManyRelation($source);
        }
        
        if (!$this->relationLoaded($relationName)) {
            try {
                $this->load($relationName);
            } catch (\Exception $e) {
                return null;
            }
        }
        
        $related = $this->getRelation($relationName);
        
        if ($related === null) {
            return null;
        }
        
        $remainingPath = implode('.', $parts);
        
        if ($related instanceof Model) {
            return $remainingPath 
                ? data_get($related, $remainingPath)
                : null;
        }
        
        return null;
    }

    protected function getValuesFromManyRelation(string $source): mixed
    {
        $parts = explode('.', $source);
        $relationName = array_shift($parts);
        
        $relationName = str_replace('*', '', $relationName);
        
        if (!$this->relationLoaded($relationName)) {
            try {
                $this->load($relationName);
            } catch (\Exception $e) {
                return null;
            }
        }
        
        $related = $this->getRelation($relationName);
        
        if ($related === null || $related->isEmpty()) {
            return null;
        }
        
        $remainingPath = implode('.', $parts);
        
        if (empty($remainingPath)) {
            return null;
        }
        
        $values = $related->pluck($remainingPath)->filter()->toArray();
        
        return empty($values) ? null : implode(' ', $values);
    }

    protected function isTranslatableAttribute(string $attribute): bool
    {
        if (property_exists($this, 'translatable')) {
            return in_array($attribute, $this->translatable);
        }
        
        return false;
    }

    protected function hasSearchableColumns(): bool
    {
        return property_exists($this, 'searchableColumns') 
            && is_array($this->searchableColumns) 
            && !empty($this->searchableColumns);
    }

    protected function getSearchableColumnsConfig(): array
    {
        return $this->searchableColumns ?? [];
    }

    protected function normalizeSearchableColumnConfig(mixed $config): array
    {
        if (is_array($config) && isset($config['sources'])) {
            return array_merge([
                'sources' => [],
                'extract_translations' => config('laravel-searchable.extract_translations', 'all'),
                'separator' => config('laravel-searchable.default_separator', ' '),
            ], $config);
        }
        
        if (is_array($config)) {
            return [
                'sources' => $config,
                'extract_translations' => config('laravel-searchable.extract_translations', 'all'),
                'separator' => config('laravel-searchable.default_separator', ' '),
            ];
        }
        
        return [
            'sources' => [$config],
            'extract_translations' => config('laravel-searchable.extract_translations', 'all'),
            'separator' => config('laravel-searchable.default_separator', ' '),
        ];
    }

    protected function getSearchableCleaningRules(): array
    {
        return property_exists($this, 'searchableCleaningRules')
            ? $this->searchableCleaningRules
            : [];
    }

    protected function validateSearchableColumn(string $column): void
    {
        if (!Schema::hasColumn($this->getTable(), $column)) {
            throw InvalidSearchableColumnException::columnNotFound(
                static::class,
                $column
            );
        }
    }

    public function getSearchableColumnNames(): array
    {
        return array_keys($this->getSearchableColumnsConfig());
    }

    public function scopeSearch($query, string $term)
    {
        if (empty(trim($term))) {
            return $query;
        }
        
        $columns = $this->getSearchableColumnNames();
        
        if (empty($columns)) {
            return $query;
        }
        
        return $query->where(function ($q) use ($columns, $term) {
            foreach ($columns as $column) {
                $q->orWhereRaw(
                    "MATCH({$column}) AGAINST(? IN NATURAL LANGUAGE MODE)",
                    [$term]
                );
            }
        });
    }

    public function scopeSearchIn($query, string|array $columns, string $term)
    {
        if (empty(trim($term))) {
            return $query;
        }
        
        $columns = is_array($columns) ? $columns : [$columns];
        
        return $query->where(function ($q) use ($columns, $term) {
            foreach ($columns as $column) {
                $q->orWhereRaw(
                    "MATCH({$column}) AGAINST(? IN NATURAL LANGUAGE MODE)",
                    [$term]
                );
            }
        });
    }

    public function scopeSearchLike($query, string|array $columns, string $term)
    {
        if (empty(trim($term))) {
            return $query;
        }
        
        $columns = is_array($columns) ? $columns : $this->getSearchableColumnNames();
        $columns = is_array($columns) ? $columns : [$columns];
        
        return $query->where(function ($q) use ($columns, $term) {
            foreach ($columns as $column) {
                $q->orWhere($column, 'LIKE', '%'.$term.'%');
            }
        });
    }
}
