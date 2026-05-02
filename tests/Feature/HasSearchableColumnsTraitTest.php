<?php

namespace EslamDev\SearchableColumns\Tests\Feature;

use EslamDev\SearchableColumns\Tests\TestCase;
use EslamDev\SearchableColumns\Traits\HasSearchableColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class HasSearchableColumnsTraitTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        Schema::dropIfExists('test_products');
        
        Schema::create('test_products', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('sku')->nullable();
            $table->searchableColumn('title_search');
            $table->searchableColumn('description_search');
            $table->searchableColumn('combined_search');
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('test_products');
        
        parent::tearDown();
    }

    public function test_automatically_populates_searchable_columns_on_save(): void
    {
        $product = TestProduct::create([
            'title' => 'iPhone 13 Pro',
            'description' => 'Latest Apple smartphone',
            'sku' => 'IPH13PRO',
        ]);

        $this->assertNotNull($product->title_search);
        $this->assertNotNull($product->description_search);
        $this->assertNotNull($product->combined_search);
    }

    public function test_cleans_and_normalizes_text(): void
    {
        $product = TestProduct::create([
            'title' => '<p>iPhone 13 Pro</p>',
            'description' => 'Latest &amp; Greatest',
        ]);

        $this->assertStringNotContainsString('<p>', $product->title_search);
        $this->assertStringNotContainsString('&amp;', $product->description_search);
        $this->assertStringContainsString('iphone', $product->title_search);
    }

    public function test_handles_arabic_text(): void
    {
        $product = TestProduct::create([
            'title' => 'هاتف أيفون',
            'description' => 'أَحْدَث هاتف',
        ]);

        $this->assertStringContainsString('هاتف', $product->title_search);
        $this->assertStringContainsString('ايفون', $product->title_search);
    }

    public function test_combines_multiple_fields(): void
    {
        $product = TestProduct::create([
            'title' => 'iPhone',
            'description' => 'Smartphone',
            'sku' => 'IPH13',
        ]);

        $this->assertStringContainsString('iphone', $product->combined_search);
        $this->assertStringContainsString('smartphone', $product->combined_search);
        $this->assertStringContainsString('iph13', $product->combined_search);
    }

    public function test_handles_null_values(): void
    {
        $product = TestProduct::create([
            'title' => 'iPhone',
            'description' => null,
            'sku' => null,
        ]);

        $this->assertNotNull($product->title_search);
        $this->assertNull($product->description_search);
    }

    public function test_updates_searchable_columns_on_update(): void
    {
        $product = TestProduct::create([
            'title' => 'iPhone 13',
            'description' => 'Old description',
        ]);

        $originalSearch = $product->combined_search;

        $product->update([
            'title' => 'iPhone 14',
            'description' => 'New description',
        ]);

        $this->assertNotEquals($originalSearch, $product->combined_search);
        $this->assertStringContainsString('iphone 14', $product->combined_search);
        $this->assertStringContainsString('new description', $product->combined_search);
    }

    public function test_handles_empty_strings_after_cleaning(): void
    {
        $product = TestProduct::create([
            'title' => '<p></p>',
            'description' => '   ',
        ]);

        $this->assertNull($product->title_search);
        $this->assertNull($product->description_search);
    }

    public function test_model_without_searchable_columns_property(): void
    {
        $product = TestProductWithoutConfig::create([
            'title' => 'Test',
        ]);

        $this->assertNull($product->title_search);
        $this->assertNull($product->description_search);
    }
}

class TestProduct extends Model
{
    use HasSearchableColumns;

    protected $table = 'test_products';
    
    protected $fillable = ['title', 'description', 'sku'];

    protected array $searchableColumns = [
        'title_search' => ['title'],
        'description_search' => ['description'],
        'combined_search' => ['title', 'description', 'sku'],
    ];
}

class TestProductWithoutConfig extends Model
{
    use HasSearchableColumns;

    protected $table = 'test_products';
    
    protected $fillable = ['title', 'description', 'sku'];
}
