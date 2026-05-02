<?php

return [
    /*
     * Default searchable column name used when not specified
     */
    'default_column_name' => 'search_text',

    /*
     * Whether to automatically create FULLTEXT indexes
     */
    'enable_fulltext' => true,

    /*
     * Minimum word length for FULLTEXT search (MySQL default is 4)
     * This is informational - actual setting must be configured in MySQL
     * Recommended: Set ft_min_word_length = 3 in MySQL config for better Arabic search
     */
    'fulltext_min_word_length' => 4,

    /*
     * Default search mode for FULLTEXT
     * Options: 'natural'
     * Note: Boolean mode support coming in future versions
     */
    'search_mode' => 'natural',

    /*
     * Whether to fallback to LIKE search if FULLTEXT returns no results
     * Note: This can impact performance on large datasets
     */
    'fallback_to_like' => false,

    /*
     * Default text cleaning rules applied to all searchable columns
     * These can be overridden per model using $searchableCleaningRules property
     */
    'cleaning_rules' => [
        'strip_html' => true,
        'decode_entities' => true,
        'normalize_arabic' => true,
        'remove_diacritics' => true,
        'lowercase' => true,
        'remove_symbols' => true,
        'collapse_whitespace' => true,
    ],

    /*
     * Arabic character normalization mappings
     * Maps variant Arabic characters to their normalized forms
     */
    'arabic_normalizations' => [
        'أ' => 'ا',
        'إ' => 'ا',
        'آ' => 'ا',
        'ة' => 'ه',
        'ى' => 'ي',
    ],

    /*
     * Arabic diacritics (tashkeel) to remove
     * Removing diacritics improves search matching
     */
    'arabic_diacritics' => [
        'َ',  // Fatha
        'ً',  // Tanween Fath
        'ُ',  // Damma
        'ٌ',  // Tanween Damm
        'ِ',  // Kasra
        'ٍ',  // Tanween Kasr
        'ْ',  // Sukun
        'ّ',  // Shadda
        'ٰ',  // Dagger Alif
    ],

    /*
     * Symbols and punctuation to remove when remove_symbols is enabled
     * These will be replaced with spaces
     */
    'symbols_to_remove' => [
        '#', '@', '!', '$', '%', '^', '&', '*', '(', ')', '+', '=',
        '{', '}', '[', ']', '|', '\\', ':', ';', '"', "'", '<', '>',
        ',', '.', '?', '/',
    ],

    /*
     * Separator used when combining multiple source fields
     * Default is a single space
     */
    'default_separator' => ' ',

    /*
     * How to handle JSON/translatable fields (Spatie Translatable, etc.)
     * Options:
     * - 'all': Extract and combine all translations (e.g., "Phone هاتف")
     * - 'default': Use only the default/current locale
     * - false: Treat as regular string (JSON encoded)
     */
    'extract_translations' => 'all',

    /*
     * Default queue name for rebuild jobs
     * Used when running: php artisan searchable:rebuild --queue
     */
    'queue' => 'default',

    /*
     * Chunk size for processing large datasets
     * Adjust based on your server memory and model complexity
     * Smaller values use less memory but may be slower
     */
    'chunk_size' => 500,

    /*
     * Maximum length for combined searchable text (in characters)
     * Set to null for no limit
     * LONGTEXT max is 4GB, but you may want to limit for performance
     */
    'max_length' => null,

    /*
     * Whether to log truncations when max_length is exceeded
     */
    'log_truncations' => true,
];
