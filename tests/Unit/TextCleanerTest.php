<?php

namespace EslamDev\SearchableColumns\Tests\Unit;

use EslamDev\SearchableColumns\Services\TextCleaner;
use EslamDev\SearchableColumns\Tests\TestCase;

class TextCleanerTest extends TestCase
{
    protected TextCleaner $cleaner;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->cleaner = new TextCleaner([
            'cleaning_rules' => [
                'strip_html' => true,
                'decode_entities' => true,
                'normalize_arabic' => true,
                'remove_diacritics' => true,
                'lowercase' => true,
                'remove_symbols' => true,
                'collapse_whitespace' => true,
            ],
            'arabic_normalizations' => [
                'أ' => 'ا',
                'إ' => 'ا',
                'آ' => 'ا',
                'ة' => 'ه',
                'ى' => 'ي',
            ],
            'arabic_diacritics' => ['َ', 'ً', 'ُ', 'ٌ', 'ِ', 'ٍ', 'ْ', 'ّ', 'ٰ'],
            'symbols_to_remove' => ['#', '@', '!', '$', '%', '^', '&', '*'],
            'default_separator' => ' ',
            'extract_translations' => 'all',
        ]);
    }

    public function test_strips_html_tags(): void
    {
        $input = '<p>Hello <strong>World</strong></p>';
        $result = $this->cleaner->clean($input);
        
        $this->assertEquals('hello world', $result);
    }

    public function test_decodes_html_entities(): void
    {
        $input = 'Hello &amp; World &quot;Test&quot;';
        $result = $this->cleaner->clean($input);
        
        $this->assertEquals('hello & world "test"', $result);
    }

    public function test_normalizes_arabic_characters(): void
    {
        $input = 'أحمد إبراهيم آمنة';
        $result = $this->cleaner->clean($input);
        
        $this->assertStringContainsString('احمد', $result);
        $this->assertStringContainsString('ابراهيم', $result);
        $this->assertStringContainsString('امنه', $result);
    }

    public function test_removes_arabic_diacritics(): void
    {
        $input = 'مُحَمَّد';
        $result = $this->cleaner->clean($input);
        
        $this->assertEquals('محمد', $result);
    }

    public function test_converts_to_lowercase(): void
    {
        $input = 'HELLO World';
        $result = $this->cleaner->clean($input);
        
        $this->assertEquals('hello world', $result);
    }

    public function test_removes_symbols(): void
    {
        $input = 'Hello@World#Test!';
        $result = $this->cleaner->clean($input);
        
        $this->assertEquals('hello world test', $result);
    }

    public function test_collapses_whitespace(): void
    {
        $input = 'Hello    World   Test';
        $result = $this->cleaner->clean($input);
        
        $this->assertEquals('hello world test', $result);
    }

    public function test_returns_null_for_empty_string(): void
    {
        $result = $this->cleaner->clean('   ');
        
        $this->assertNull($result);
    }

    public function test_returns_null_for_null_input(): void
    {
        $result = $this->cleaner->clean(null);
        
        $this->assertNull($result);
    }

    public function test_extracts_all_translations(): void
    {
        $input = ['en' => 'Phone', 'ar' => 'هاتف'];
        $result = $this->cleaner->clean($input);
        
        $this->assertStringContainsString('phone', $result);
        $this->assertStringContainsString('هاتف', $result);
    }

    public function test_extracts_default_translation(): void
    {
        $cleaner = new TextCleaner([
            'cleaning_rules' => ['lowercase' => true],
            'extract_translations' => 'default',
        ]);
        
        app()->setLocale('en');
        $input = ['en' => 'Phone', 'ar' => 'هاتف'];
        $result = $cleaner->clean($input);
        
        $this->assertEquals('phone', $result);
    }

    public function test_combines_multiple_fields(): void
    {
        $values = ['Hello', 'World', 'Test'];
        $result = $this->cleaner->combineFields($values);
        
        $this->assertEquals('Hello World Test', $result);
    }

    public function test_combines_fields_with_custom_separator(): void
    {
        $values = ['Hello', 'World', 'Test'];
        $result = $this->cleaner->combineFields($values, ' | ');
        
        $this->assertEquals('Hello | World | Test', $result);
    }

    public function test_filters_empty_values_when_combining(): void
    {
        $values = ['Hello', '', 'World', null, 'Test'];
        $result = $this->cleaner->combineFields($values);
        
        $this->assertEquals('Hello World Test', $result);
    }

    public function test_cleaning_with_custom_rules(): void
    {
        $input = '<p>HELLO</p>';
        $result = $this->cleaner->clean($input, [
            'strip_html' => true,
            'lowercase' => false,
        ]);
        
        $this->assertEquals('HELLO', $result);
    }

    public function test_full_cleaning_pipeline(): void
    {
        $input = '<p>مُحَمَّد &amp; أَحْمَد</p>';
        $result = $this->cleaner->clean($input);
        
        $this->assertStringNotContainsString('<p>', $result);
        $this->assertStringNotContainsString('&amp;', $result);
        $this->assertStringNotContainsString('َ', $result);
        $this->assertStringContainsString('محمد', $result);
        $this->assertStringContainsString('احمد', $result);
    }
}
