<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportProductsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_imports_products_from_csv_file()
    {
        // Create a test CSV file
        $csvContent = "Product Code,Product Name,Product Description,Stock,Cost in GBP,Discontinued\n";
        $csvContent .= "P0001,TV,32\" TV,10,399.99,\n";
        $csvContent .= "P0002,Monitor,24\" Monitor,15,199.99,\n";
        
        $tempFile = tempnam(sys_get_temp_dir(), 'test_products') . '.csv';
        file_put_contents($tempFile, $csvContent);

        $this->artisan('products:import', ['file' => $tempFile])
            ->expectsOutput('Starting import...')
            ->assertExitCode(0);

        // Verify products were imported
        $this->assertDatabaseHas('tblProductData', ['strProductCode' => 'P0001']);
        $this->assertDatabaseHas('tblProductData', ['strProductCode' => 'P0002']);

        // Clean up
        unlink($tempFile);
    }

    public function test_test_mode_does_not_save_data()
    {
        // Create a test CSV file
        $csvContent = "Product Code,Product Name,Product Description,Stock,Cost in GBP,Discontinued\n";
        $csvContent .= "P0001,TV,32\" TV,10,399.99,\n";
        
        $tempFile = tempnam(sys_get_temp_dir(), 'test_products') . '.csv';
        file_put_contents($tempFile, $csvContent);

        $this->artisan('products:import', ['file' => $tempFile, '--test' => true])
            ->assertExitCode(0);

        // Verify products were NOT imported in test mode
        $this->assertDatabaseMissing('tblProductData', ['strProductCode' => 'P0001']);

        // Clean up
        unlink($tempFile);
    }

    public function test_handles_nonexistent_file()
    {
        $this->artisan('products:import', ['file' => 'nonexistent.csv'])
            ->expectsOutput('File not found: nonexistent.csv')
            ->assertExitCode(1);
    }

    public function test_skips_products_based_on_business_rules()
    {
        // Create a test CSV file with products that should be skipped
        $csvContent = "Product Code,Product Name,Product Description,Stock,Cost in GBP,Discontinued\n";
        $csvContent .= "P0001,TV,32\" TV,10,399.99,\n"; // Should be imported
        $csvContent .= "P0002,Expensive TV,Very expensive,10,1200.00,\n"; // Should be skipped - price > 1000
        $csvContent .= "P0003,Cheap Item,Low price and stock,5,3.44,\n"; // Should be skipped - price < 5 and stock < 10
        
        $tempFile = tempnam(sys_get_temp_dir(), 'test_products') . '.csv';
        file_put_contents($tempFile, $csvContent);

        $this->artisan('products:import', ['file' => $tempFile])
            ->assertExitCode(0);

        // Verify only valid product was imported
        $this->assertDatabaseHas('tblProductData', ['strProductCode' => 'P0001']);
        $this->assertDatabaseMissing('tblProductData', ['strProductCode' => 'P0002']);
        $this->assertDatabaseMissing('tblProductData', ['strProductCode' => 'P0003']);

        // Clean up
        unlink($tempFile);
    }

    public function test_handles_discontinued_products()
    {
        // Create a test CSV file with discontinued product
        $csvContent = "Product Code,Product Name,Product Description,Stock,Cost in GBP,Discontinued\n";
        $csvContent .= "P0001,Old TV,Discontinued TV,10,399.99,yes\n";
        
        $tempFile = tempnam(sys_get_temp_dir(), 'test_products') . '.csv';
        file_put_contents($tempFile, $csvContent);

        $this->artisan('products:import', ['file' => $tempFile])
            ->assertExitCode(0);

        // Verify product was imported with discontinued date
        $product = Product::where('strProductCode', 'P0001')->first();
        $this->assertNotNull($product);
        $this->assertNotNull($product->dtmDiscontinued);

        // Clean up
        unlink($tempFile);
    }

    public function test_handles_malformed_csv_data()
    {
        // Create a test CSV file with some malformed data
        $csvContent = "Product Code,Product Name,Product Description,Stock,Cost in GBP,Discontinued\n";
        $csvContent .= "P0001,TV,32\" TV,10,399.99,\n"; // Valid
        $csvContent .= ",Missing Code,Description,10,199.99,\n"; // Missing product code - should be skipped
        $csvContent .= "P0003,,Missing name,10,299.99,\n"; // Missing product name - should be skipped
        $csvContent .= "P0004,Valid Product,Description,10,199.99,\n"; // Valid
        
        $tempFile = tempnam(sys_get_temp_dir(), 'test_products') . '.csv';
        file_put_contents($tempFile, $csvContent);

        $this->artisan('products:import', ['file' => $tempFile])
            ->assertExitCode(0);

        // Verify only valid products were imported
        $this->assertDatabaseHas('tblProductData', ['strProductCode' => 'P0001']);
        $this->assertDatabaseMissing('tblProductData', ['strProductCode' => '']);
        $this->assertDatabaseMissing('tblProductData', ['strProductCode' => 'P0003']);
        $this->assertDatabaseHas('tblProductData', ['strProductCode' => 'P0004']);

        // Clean up
        unlink($tempFile);
    }
}
