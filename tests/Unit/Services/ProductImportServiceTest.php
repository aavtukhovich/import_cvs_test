<?php

namespace Tests\Unit\Services;

use App\Data\ProductData;
use App\Models\Product;
use App\Services\ProductImportService;
use App\Imports\Rules\PriceValidationRule;
use App\Imports\Rules\StockValidationRule;
use App\Imports\Rules\DiscontinuedRule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductImportServiceTest extends TestCase
{
    use RefreshDatabase;

    private ProductImportService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ProductImportService(
            new PriceValidationRule(),
            new StockValidationRule(),
            new DiscontinuedRule()
        );
    }

    public function test_processes_valid_product(): void
    {
        $productData = new ProductData(
            name: 'Test Product',
            desc: 'Test Description',
            code: 'TEST001',
            price: 99.99,
            stock: 10,
            discontinued: false
        );

        $this->service->processProduct($productData, 1);

        $report = $this->service->getReport();
        $this->assertEquals(1, $report['processed']);
        $this->assertEquals(1, $report['successful']);
        $this->assertEquals(0, $report['skipped']);

        $product = Product::where('strProductCode', 'TEST001')->first();
        $this->assertNotNull($product);
        $this->assertEquals('Test Product', $product->strProductName);
    }

    public function test_skips_product_with_high_price(): void
    {
        $productData = new ProductData(
            name: 'Expensive Product',
            desc: 'Very expensive',
            code: 'TEST002',
            price: 1200.00,
            stock: 10,
            discontinued: false
        );

        $this->service->processProduct($productData, 1);

        $report = $this->service->getReport();
        $this->assertEquals(1, $report['processed']);
        $this->assertEquals(0, $report['successful']);
        $this->assertEquals(1, $report['skipped']);

        $product = Product::where('strProductCode', 'TEST002')->first();
        $this->assertNull($product);
    }

    public function test_skips_product_with_low_price_and_low_stock(): void
    {
        $productData = new ProductData(
            name: 'Cheap Product',
            desc: 'Low price and stock',
            code: 'TEST003',
            price: 3.00,
            stock: 5,
            discontinued: false
        );

        $this->service->processProduct($productData, 1);

        $report = $this->service->getReport();
        $this->assertEquals(1, $report['processed']);
        $this->assertEquals(0, $report['successful']);
        $this->assertEquals(1, $report['skipped']);
    }

    public function test_processes_discontinued_product(): void
    {
        $productData = new ProductData(
            name: 'Discontinued Product',
            desc: 'No longer available',
            code: 'TEST004',
            price: 50.00,
            stock: 10,
            discontinued: true
        );

        $this->service->processProduct($productData, 1);

        $report = $this->service->getReport();
        $this->assertEquals(1, $report['successful']);

        $product = Product::where('strProductCode', 'TEST004')->first();
        $this->assertNotNull($product);
        $this->assertNotNull($product->dtmDiscontinued);
    }

    public function test_test_mode_does_not_save_products(): void
    {
        $this->service->setTestMode(true);

        $productData = new ProductData(
            name: 'Test Product',
            desc: 'Test Description',
            code: 'TEST005',
            price: 99.99,
            stock: 10,
            discontinued: false
        );

        $this->service->processProduct($productData, 1);

        $report = $this->service->getReport();
        $this->assertEquals(1, $report['processed']);
        $this->assertEquals(1, $report['successful']);

        $product = Product::where('strProductCode', 'TEST005')->first();
        $this->assertNull($product);
    }

    public function test_updates_existing_product(): void
    {
        // Create existing product
        Product::create([
            'strProductCode' => 'TEST006',
            'strProductName' => 'Old Name',
            'strProductDesc' => 'Old Description',
            'price' => 100.00,
            'stock' => 5,
            'dtmAdded' => now(),
        ]);

        $productData = new ProductData(
            name: 'Updated Name',
            desc: 'Updated Description',
            code: 'TEST006',
            price: 150.00,
            stock: 20,
            discontinued: false
        );

        $this->service->processProduct($productData, 1);

        $product = Product::where('strProductCode', 'TEST006')->first();
        $this->assertEquals('Updated Name', $product->strProductName);
        $this->assertEquals('Updated Description', $product->strProductDesc);
        $this->assertEquals(150.00, $product->price);
        $this->assertEquals(20, $product->stock);
    }

    public function test_skips_product_with_empty_code(): void
    {
        $productData = new ProductData(
            name: 'Test Product',
            desc: 'Test Description',
            code: '',
            price: 99.99,
            stock: 10,
            discontinued: false
        );

        $this->service->processProduct($productData, 1);

        $report = $this->service->getReport();
        $this->assertEquals(1, $report['processed']);
        $this->assertEquals(0, $report['successful']);
        $this->assertEquals(1, $report['skipped']);
    }

    public function test_skips_product_with_empty_name(): void
    {
        $productData = new ProductData(
            name: '',
            desc: 'Test Description',
            code: 'TEST007',
            price: 99.99,
            stock: 10,
            discontinued: false
        );

        $this->service->processProduct($productData, 1);

        $report = $this->service->getReport();
        $this->assertEquals(1, $report['processed']);
        $this->assertEquals(0, $report['successful']);
        $this->assertEquals(1, $report['skipped']);
    }

    public function test_report_includes_errors(): void
    {
        $productData = new ProductData(
            name: 'Test Product',
            desc: 'Test Description',
            code: '',
            price: 99.99,
            stock: 10,
            discontinued: false
        );

        $this->service->processProduct($productData, 1);

        $report = $this->service->getReport();
        $this->assertNotEmpty($report['errors']);
        $this->assertStringContainsString('empty', $report['errors'][0]['message']);
    }

    public function test_reset_report_clears_statistics(): void
    {
        $productData = new ProductData(
            name: 'Test Product',
            desc: 'Test Description',
            code: 'TEST008',
            price: 99.99,
            stock: 10,
            discontinued: false
        );

        $this->service->processProduct($productData, 1);
        $this->service->resetReport();

        $report = $this->service->getReport();
        $this->assertEquals(0, $report['processed']);
        $this->assertEquals(0, $report['successful']);
        $this->assertEquals(0, $report['skipped']);
        $this->assertEmpty($report['errors']);
    }
}

