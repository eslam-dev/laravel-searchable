<?php

namespace EslamDev\SearchableColumns\Tests\Unit;

use EslamDev\SearchableColumns\Tests\TestCase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class SearchableColumnMacroTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        Schema::dropIfExists('test_table');
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('test_table');
        
        parent::tearDown();
    }

    public function test_searchable_column_macro_exists(): void
    {
        $this->assertTrue(
            Blueprint::hasMacro('searchableColumn'),
            'searchableColumn macro should be registered'
        );
    }

    public function test_creates_longtext_column(): void
    {
        Schema::create('test_table', function (Blueprint $table) {
            $table->id();
            $table->searchableColumn('search_text');
            $table->timestamps();
        });

        $this->assertTrue(Schema::hasColumn('test_table', 'search_text'));
        
        $columns = Schema::getColumns('test_table');
        $searchColumn = collect($columns)->firstWhere('name', 'search_text');
        
        $this->assertNotNull($searchColumn);
        $this->assertEquals('longtext', strtolower($searchColumn['type_name']));
    }

    public function test_column_is_nullable(): void
    {
        Schema::create('test_table', function (Blueprint $table) {
            $table->id();
            $table->searchableColumn('search_text');
            $table->timestamps();
        });

        $columns = Schema::getColumns('test_table');
        $searchColumn = collect($columns)->firstWhere('name', 'search_text');
        
        $this->assertTrue($searchColumn['nullable']);
    }

    public function test_creates_multiple_searchable_columns(): void
    {
        Schema::create('test_table', function (Blueprint $table) {
            $table->id();
            $table->searchableColumn('title_search');
            $table->searchableColumn('description_search');
            $table->searchableColumn('combined_search');
            $table->timestamps();
        });

        $this->assertTrue(Schema::hasColumn('test_table', 'title_search'));
        $this->assertTrue(Schema::hasColumn('test_table', 'description_search'));
        $this->assertTrue(Schema::hasColumn('test_table', 'combined_search'));
    }

    public function test_can_disable_fulltext_index(): void
    {
        Schema::create('test_table', function (Blueprint $table) {
            $table->id();
            $table->searchableColumn('search_text', fulltext: false);
            $table->timestamps();
        });

        $this->assertTrue(Schema::hasColumn('test_table', 'search_text'));
    }

    public function test_macro_returns_fluent_interface(): void
    {
        Schema::create('test_table', function (Blueprint $table) {
            $result = $table->searchableColumn('search_text');
            
            $this->assertInstanceOf(\Illuminate\Database\Schema\ColumnDefinition::class, $result);
        });

        $this->assertTrue(Schema::hasTable('test_table'));
    }
}
