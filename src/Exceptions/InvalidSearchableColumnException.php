<?php

namespace EslamDev\SearchableColumns\Exceptions;

use Exception;

class InvalidSearchableColumnException extends Exception
{
    public static function columnNotFound(string $model, string $column): self
    {
        return new self(
            "Searchable column '{$column}' not found in table for model '{$model}'. ".
            "Did you forget to add it in your migration using \$table->searchableColumn('{$column}')?"
        );
    }

    public static function invalidConfiguration(string $model, string $message): self
    {
        return new self(
            "Invalid searchable column configuration for model '{$model}': {$message}"
        );
    }

    public static function unsupportedDatabase(string $driver): self
    {
        return new self(
            "Database driver '{$driver}' does not support FULLTEXT search. ".
            "This package currently supports MySQL/MariaDB only."
        );
    }
}
