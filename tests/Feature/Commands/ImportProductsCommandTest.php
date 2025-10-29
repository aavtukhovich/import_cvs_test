<?php

namespace Tests\Feature\Commands;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportProductsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_fails_with_nonexistent_file(): void
    {
        $this->artisan('products:import', ['file' => 'nonexistent.csv'])
            ->expectsOutput('File not found: nonexistent.csv')
            ->assertExitCode(1);
    }

    public function test_command_runs_in_test_mode(): void
    {
        $filePath = base_path('stock.csv');

        $this->artisan('products:import', [
            'file' => $filePath,
            '--test' => true,
        ])
            ->expectsOutput('Running in TEST mode - no data will be saved to database')
            ->assertExitCode(0);

        // Ensure no products were saved
        $this->assertEquals(0, Product::count());
    }

    public function test_command_imports_valid_products(): void
    {
        $filePath = base_path('stock.csv');

        $this->artisan('products:import', ['file' => $filePath])
            ->assertExitCode(0);

        // Check that some products were imported
        $this->assertGreaterThan(0, Product::count());

        // Check specific product
        $product = Product::where('strProductCode', 'P0001')->first();
        $this->assertNotNull($product);
        $this->assertEquals('TV', $product->strProductName);
    }

    public function test_command_skips_products_with_high_price(): void
    {
        $filePath = base_path('stock.csv');

        $this->artisan('products:import', ['file' => $filePath])
            ->assertExitCode(0);

        // P0027 and P0028 should be skipped (price > 1000)
        $this->assertNull(Product::where('strProductCode', 'P0027')->first());
        $this->assertNull(Product::where('strProductCode', 'P0028')->first());
    }

    public function test_command_handles_discontinued_products(): void
    {
        $filePath = base_path('stock.csv');

        $this->artisan('products:import', ['file' => $filePath])
            ->assertExitCode(0);

        // P0002 is discontinued
        $product = Product::where('strProductCode', 'P0002')->first();
        $this->assertNotNull($product);
        $this->assertNotNull($product->dtmDiscontinued);
    }

    public function test_command_updates_existing_products(): void
    {
        // Create initial product
        Product::create([
            'strProductCode' => 'P0001',
            'strProductName' => 'Old Name',
            'strProductDesc' => 'Old Description',
            'price' => 100.00,
            'stock' => 5,
            'dtmAdded' => now(),
        ]);

        $filePath = base_path('stock.csv');

        $this->artisan('products:import', ['file' => $filePath])
            ->assertExitCode(0);

        // Check that product was updated
        $product = Product::where('strProductCode', 'P0001')->first();
        $this->assertEquals('TV', $product->strProductName);
        // Just check it contains "Tv" to avoid encoding issues
        $this->assertStringContainsString('Tv', $product->strProductDesc);
    }
}

