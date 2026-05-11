<?php

namespace EslamDev\SearchableColumns\Services;

class TextCleaner
{
    protected array $config;

    public function __construct(array $config = [])
    {
        $this->config = $config;
    }

    public function clean(string|array|null $text, array $rules = []): ?string
    {
        if ($text === null) {
            return null;
        }

        if (is_array($text)) {
            $text = $this->extractFromArray($text, $rules);
        }

        if (empty($text)) {
            return null;
        }

        $rules = array_merge(
            $this->config['cleaning_rules'] ?? [],
            $rules
        );

        $cleaned = $text;

        if ($rules['strip_html'] ?? true) {
            $cleaned = $this->stripHtml($cleaned);
        }

        if ($rules['decode_entities'] ?? true) {
            $cleaned = $this->decodeEntities($cleaned);
        }

        if ($rules['normalize_arabic'] ?? true) {
            $cleaned = $this->normalizeArabic($cleaned);
        }

        if ($rules['remove_diacritics'] ?? true) {
            $cleaned = $this->removeDiacritics($cleaned);
        }

        if ($rules['lowercase'] ?? true) {
            $cleaned = $this->toLowerCase($cleaned);
        }

        if ($rules['remove_symbols'] ?? true) {
            $cleaned = $this->removeSymbols($cleaned);
        }

        if ($rules['collapse_whitespace'] ?? true) {
            $cleaned = $this->collapseWhitespace($cleaned);
        }

        $cleaned = trim($cleaned);

        return empty($cleaned) ? null : $cleaned;
    }

    protected function stripHtml(string $text): string
    {
        return strip_tags($text);
    }

    protected function decodeEntities(string $text): string
    {
        return html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    protected function normalizeArabic(string $text): string
    {
        $normalizations = $this->config['arabic_normalizations'] ?? [
            'أ' => 'ا',
            'إ' => 'ا',
            'آ' => 'ا',
            'ة' => 'ه',
            'ى' => 'ي',
        ];

        return str_replace(
            array_keys($normalizations),
            array_values($normalizations),
            $text
        );
    }

    protected function removeDiacritics(string $text): string
    {
        $diacritics = $this->config['arabic_diacritics'] ?? [
            'َ', 'ً', 'ُ', 'ٌ', 'ِ', 'ٍ', 'ْ', 'ّ', 'ٰ',
        ];

        return str_replace($diacritics, '', $text);
    }

    protected function toLowerCase(string $text): string
    {
        return mb_strtolower($text, 'UTF-8');
    }

    protected function removeSymbols(string $text): string
    {
        $symbols = $this->config['symbols_to_remove'] ?? [
            '#', '@', '!', '$', '%', '^', '&', '*', '(', ')', '+', '=',
            '{', '}', '[', ']', '|', '\\', ':', ';', '"', "'", '<', '>',
            ',', '.', '?', '/',
        ];

        return str_replace($symbols, ' ', $text);
    }

    protected function collapseWhitespace(string $text): string
    {
        return preg_replace('/\s+/', ' ', $text);
    }

    protected function extractFromArray(array $data, array $rules = []): string
    {
        $extractTranslations = $rules['extract_translations'] 
            ?? $this->config['extract_translations'] 
            ?? 'all';

        if ($extractTranslations === false || $extractTranslations === 'false') {
            return (string) json_encode($data);
        }

        if ($extractTranslations === 'default') {
            $locale = app()->getLocale();
            return $data[$locale] ?? '';
        }

        if ($extractTranslations === 'all') {
            return implode(' ', array_values($data));
        }

        return implode(' ', array_values($data));
    }

    public function combineFields(array $values, string $separator = null): string
    {
        $separator = $separator ?? $this->config['default_separator'] ?? ' ';
        
        // Process each value - if it's an array (translatable field), extract all translations
        $processedValues = array_map(function ($value) {
            if (is_array($value)) {
                return implode(' ', array_values($value));
            }
            return $value;
        }, $values);
        
        $cleaned = array_filter($processedValues, fn($v) => !empty($v));
        
        return implode($separator, $cleaned);
    }
}
