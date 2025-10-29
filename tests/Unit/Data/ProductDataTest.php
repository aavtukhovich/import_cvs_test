<?php

namespace Tests\Unit\Data;

use App\Data\ProductData;
use PHPUnit\Framework\TestCase;

class ProductDataTest extends TestCase
{
    public function test_creates_from_csv_row(): void
    {
        $csvRow = [
            'product_code' => 'P0001',
            'product_name' => 'Test TV',
            'product_description' => '32" TV',
            'stock' => '10',
            'cost_in_gbp' => '399.99',
            'discontinued' => '',
        ];

        $productData = ProductData::fromCsvRow($csvRow);

        $this->assertEquals('Test TV', $productData->name);
        $this->assertEquals('32" TV', $productData->desc);
        $this->assertEquals('P0001', $productData->code);
        $this->assertEquals(399.99, $productData->price);
        $this->assertEquals(10, $productData->stock);
        $this->assertFalse($productData->discontinued);
    }

    public function test_parses_discontinued_yes(): void
    {
        $csvRow = [
            'product_code' => 'P0002',
            'product_name' => 'Old Product',
            'product_description' => 'Description',
            'stock' => '5',
            'cost_in_gbp' => '50.00',
            'discontinued' => 'yes',
        ];

        $productData = ProductData::fromCsvRow($csvRow);

        $this->assertTrue($productData->discontinued);
    }

    public function test_parses_price_with_currency_symbol(): void
    {
        $csvRow = [
            'product_code' => 'P0003',
            'product_name' => 'Product',
            'product_description' => 'Description',
            'stock' => '10',
            'cost_in_gbp' => '$4.33',
            'discontinued' => '',
        ];

        $productData = ProductData::fromCsvRow($csvRow);

        $this->assertEquals(4.33, $productData->price);
    }

    public function test_handles_empty_stock(): void
    {
        $csvRow = [
            'product_code' => 'P0004',
            'product_name' => 'Product',
            'product_description' => 'Description',
            'stock' => '',
            'cost_in_gbp' => '25.00',
            'discontinued' => '',
        ];

        $productData = ProductData::fromCsvRow($csvRow);

        $this->assertEquals(0, $productData->stock);
    }

    public function test_trims_whitespace(): void
    {
        $csvRow = [
            'product_code' => '  P0005  ',
            'product_name' => '  Product Name  ',
            'product_description' => '  Description  ',
            'stock' => '10',
            'cost_in_gbp' => '25.00',
            'discontinued' => '',
        ];

        $productData = ProductData::fromCsvRow($csvRow);

        $this->assertEquals('P0005', $productData->code);
        $this->assertEquals('Product Name', $productData->name);
        $this->assertEquals('Description', $productData->desc);
    }
}

