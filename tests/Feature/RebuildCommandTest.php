<?php

namespace EslamDev\SearchableColumns\Tests\Feature;

use EslamDev\SearchableColumns\Tests\TestCase;
use EslamDev\SearchableColumns\Traits\HasSearchableColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

class RebuildCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        Schema::dropIfExists('rebuildable_products');
        
        Schema::create('rebuildable_products', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('content')->nullable();
            $table->searchableColumn('search_text');
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('rebuildable_products');
        
        parent::tearDown();
    }

    public function test_rebuild_command_exists(): void
    {
        $commands = Artisan::all();
        
        $this->assertArrayHasKey('searchable:rebuild', $commands);
    }

    public function test_rebuild_command_updates_existing_records(): void
    {
        $product = RebuildableProduct::create([
            'title' => 'Test Product',
            'content' => 'Test Content',
        ]);

        $product->update(['search_text' => null]);
        $this->assertNull($product->fresh()->search_text);

        Artisan::call('searchable:rebuild', [
            '--model' => RebuildableProduct::class,
        ]);

        $product = $product->fresh();
        $this->assertNotNull($product->search_text);
        $this->assertStringContainsString('test product', $product->search_text);
        $this->assertStringContainsString('test content', $product->search_text);
    }

    public function test_rebuild_command_processes_multiple_records(): void
    {
        $products = collect();
        for ($i = 1; $i <= 10; $i++) {
            $products->push(RebuildableProduct::create([
                'title' => "Product {$i}",
                'content' => "Content {$i}",
            ]));
        }

        RebuildableProduct::query()->update(['search_text' => null]);

        Artisan::call('searchable:rebuild', [
            '--model' => RebuildableProduct::class,
        ]);

        $updatedCount = RebuildableProduct::whereNotNull('search_text')->count();
        $this->assertEquals(10, $updatedCount);
    }

    public function test_rebuild_command_handles_invalid_model(): void
    {
        $exitCode = Artisan::call('searchable:rebuild', [
            '--model' => 'App\\Models\\NonExistentModel',
        ]);

        $this->assertEquals(1, $exitCode);
    }

    public function test_rebuild_command_handles_model_without_trait(): void
    {
        $exitCode = Artisan::call('searchable:rebuild', [
            '--model' => Model::class,
        ]);

        $this->assertEquals(1, $exitCode);
    }

    public function test_rebuild_command_with_verbose_option(): void
    {
        RebuildableProduct::create([
            'title' => 'Test Product',
            'content' => 'Test Content',
        ]);

        $exitCode = Artisan::call('searchable:rebuild', [
            '--model' => RebuildableProduct::class,
            '--verbose' => true,
        ]);

        $this->assertEquals(0, $exitCode);
        $output = Artisan::output();
        $this->assertStringContainsString('Rebuilding searchable columns', $output);
    }
}

class RebuildableProduct extends Model
{
    use HasSearchableColumns;

    protected $table = 'rebuildable_products';
    
    protected $fillable = ['title', 'content'];

    protected array $searchableColumns = [
        'search_text' => ['title', 'content'],
    ];
}
