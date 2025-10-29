<?php

namespace Tests\Unit\ImportRules;

use App\Data\ProductData;
use App\Imports\Rules\DiscontinuedRule;
use PHPUnit\Framework\TestCase;

class DiscontinuedRuleTest extends TestCase
{
    private DiscontinuedRule $rule;

    protected function setUp(): void
    {
        parent::setUp();
        $this->rule = new DiscontinuedRule();
    }

    public function test_identifies_discontinued_product(): void
    {
        $product = new ProductData(
            name: 'Test Product',
            desc: 'Test Description',
            code: 'TEST001',
            price: 50.00,
            stock: 10,
            discontinued: true
        );

        $this->assertTrue($this->rule->passes($product));
    }

    public function test_identifies_active_product(): void
    {
        $product = new ProductData(
            name: 'Test Product',
            desc: 'Test Description',
            code: 'TEST002',
            price: 50.00,
            stock: 10,
            discontinued: false
        );

        $this->assertFalse($this->rule->passes($product));
    }
}

