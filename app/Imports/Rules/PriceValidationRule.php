<?php

namespace App\Imports\Rules;

use App\Data\ProductData;
use App\Imports\Contracts\ImportValidationRule;

/**
 * Validates product price 
 * - Rejects products with price > 1000
 */
class PriceValidationRule implements ImportValidationRule
{
    public function passes(ProductData $product): bool
    {
        if ($product->price > 1000) {
            return false;
        }

        return true;
    }

    public function getReason(ProductData $product): string
    {
        if ($product->price > 1000) {
            return 'price > 1000';
        }

        return '';
    }
}
