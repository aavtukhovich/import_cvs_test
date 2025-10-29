<?php

namespace Tests\Unit\ImportRules;

use App\Data\ProductData;
use App\Imports\Rules\PriceValidationRule;
use PHPUnit\Framework\TestCase;

class PriceValidationRuleTest extends TestCase
{
    private PriceValidationRule $rule;

    protected function setUp(): void
    {
        parent::setUp();
        $this->rule = new PriceValidationRule();
    }

    public function test_rejects_product_with_price_above_1000(): void
    {
        $product = new ProductData(
            name: 'Test Product',
            desc: 'Test Description',
            code: 'TEST001',
            price: 1200.00,
            stock: 50,
            discontinued: false
        );

        $this->assertFalse($this->rule->passes($product));
        $this->assertEquals('price > 1000', $this->rule->getReason($product));
    }

    public function test_accepts_product_with_low_price_and_low_stock(): void
    {
        $product = new ProductData(
            name: 'Test Product',
            desc: 'Test Description',
            code: 'TEST002',
            price: 3.50,
            stock: 5,
            discontinued: false
        );

        $this->assertTrue($this->rule->passes($product));
    }

    public function test_accepts_product_with_low_price_but_high_stock(): void
    {
        $product = new ProductData(
            name: 'Test Product',
            desc: 'Test Description',
            code: 'TEST003',
            price: 3.50,
            stock: 50,
            discontinued: false
        );

        $this->assertTrue($this->rule->passes($product));
    }

    public function test_accepts_product_with_normal_price(): void
    {
        $product = new ProductData(
            name: 'Test Product',
            desc: 'Test Description',
            code: 'TEST004',
            price: 99.99,
            stock: 10,
            discontinued: false
        );

        $this->assertTrue($this->rule->passes($product));
    }
}

