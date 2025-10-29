<?php

namespace Tests\Unit\ImportRules;

use App\Data\ProductData;
use App\Imports\Rules\StockValidationRule;
use PHPUnit\Framework\TestCase;

class StockValidationRuleTest extends TestCase
{
    private StockValidationRule $rule;

    protected function setUp(): void
    {
        parent::setUp();
        $this->rule = new StockValidationRule();
    }

    public function test_rejects_product_with_low_stock_and_low_price(): void
    {
        $product = new ProductData(
            name: 'Test Product',
            desc: 'Test Description',
            code: 'TEST001',
            price: 3.00,
            stock: 5,
            discontinued: false
        );

        $this->assertFalse($this->rule->passes($product));
        $this->assertEquals('stock < 10 and price < 5', $this->rule->getReason($product));
    }

    public function test_accepts_product_with_low_stock_but_high_price(): void
    {
        $product = new ProductData(
            name: 'Test Product',
            desc: 'Test Description',
            code: 'TEST002',
            price: 99.99,
            stock: 2,
            discontinued: false
        );

        $this->assertTrue($this->rule->passes($product));
    }

    public function test_accepts_product_with_normal_stock(): void
    {
        $product = new ProductData(
            name: 'Test Product',
            desc: 'Test Description',
            code: 'TEST003',
            price: 25.00,
            stock: 50,
            discontinued: false
        );

        $this->assertTrue($this->rule->passes($product));
    }
}

