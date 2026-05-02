<?php

namespace EslamDev\SearchableColumns\Tests\Feature;

use EslamDev\SearchableColumns\Tests\TestCase;
use EslamDev\SearchableColumns\Traits\HasSearchableColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class SearchScopesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        Schema::dropIfExists('searchable_products');
        
        Schema::create('searchable_products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->searchableColumn('name_search');
            $table->searchableColumn('description_search');
            $table->searchableColumn('full_search');
            $table->timestamps();
        });

        $this->seedTestData();
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('searchable_products');
        
        parent::tearDown();
    }

    protected function seedTestData(): void
    {
        SearchableProduct::create([
            'name' => 'iPhone 13 Pro',
            'description' => 'Latest Apple smartphone with amazing features',
        ]);

        SearchableProduct::create([
            'name' => 'Samsung Galaxy S21',
            'description' => 'Android phone with great camera',
        ]);

        SearchableProduct::create([
            'name' => 'MacBook Pro',
            'description' => 'Powerful laptop from Apple',
        ]);
    }

    public function test_search_scope_finds_matching_records(): void
    {
        $results = SearchableProduct::search('iphone')->get();

        $this->assertCount(1, $results);
        $this->assertEquals('iPhone 13 Pro', $results->first()->name);
    }

    public function test_search_scope_searches_all_searchable_columns(): void
    {
        $results = SearchableProduct::search('apple')->get();

        $this->assertGreaterThanOrEqual(2, $results->count());
    }

    public function test_search_scope_handles_empty_term(): void
    {
        $results = SearchableProduct::search('')->get();

        $this->assertCount(3, $results);
    }

    public function test_search_scope_handles_whitespace_term(): void
    {
        $results = SearchableProduct::search('   ')->get();

        $this->assertCount(3, $results);
    }

    public function test_search_in_specific_column(): void
    {
        $results = SearchableProduct::searchIn('name_search', 'iphone')->get();

        $this->assertCount(1, $results);
        $this->assertEquals('iPhone 13 Pro', $results->first()->name);
    }

    public function test_search_in_multiple_columns(): void
    {
        $results = SearchableProduct::searchIn(
            ['name_search', 'description_search'],
            'phone'
        )->get();

        $this->assertGreaterThanOrEqual(2, $results->count());
    }

    public function test_search_like_fallback(): void
    {
        $results = SearchableProduct::searchLike('name_search', 'iPhone')->get();

        $this->assertGreaterThanOrEqual(1, $results->count());
    }

    public function test_search_like_with_partial_match(): void
    {
        $results = SearchableProduct::searchLike('name_search', 'Pro')->get();

        $this->assertGreaterThanOrEqual(2, $results->count());
    }

    public function test_search_combined_with_other_filters(): void
    {
        $results = SearchableProduct::search('apple')
            ->where('name', 'LIKE', '%Pro%')
            ->get();

        $this->assertGreaterThanOrEqual(1, $results->count());
    }

    public function test_search_with_arabic_text(): void
    {
        SearchableProduct::create([
            'name' => 'هاتف آيفون',
            'description' => 'هاتف ذكي من أبل',
        ]);

        $results = SearchableProduct::search('هاتف')->get();

        $this->assertGreaterThanOrEqual(1, $results->count());
    }

    public function test_get_searchable_column_names(): void
    {
        $product = new SearchableProduct();
        $columns = $product->getSearchableColumnNames();

        $this->assertIsArray($columns);
        $this->assertContains('name_search', $columns);
        $this->assertContains('description_search', $columns);
        $this->assertContains('full_search', $columns);
    }
}

class SearchableProduct extends Model
{
    use HasSearchableColumns;

    protected $table = 'searchable_products';
    
    protected $fillable = ['name', 'description'];

    protected array $searchableColumns = [
        'name_search' => ['name'],
        'description_search' => ['description'],
        'full_search' => ['name', 'description'],
    ];
}
