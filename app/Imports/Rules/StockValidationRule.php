<?php

namespace App\Imports\Rules;

use App\Data\ProductData;
use App\Imports\Contracts\ImportValidationRule;

/**
 * Validates product stock levels
 * - Rejects products with stock < 10 AND price < 5
 */
class StockValidationRule implements ImportValidationRule
{
    public function passes(ProductData $product): bool
    {
        if ($product->stock < 10 && $product->price < 5) {
            return false;
        }

        return true;
    }

    public function getReason(ProductData $product): string
    {
        if ($product->stock < 10 && $product->price < 5) {
            return 'stock < 10 and price < 5';
        }

        return '';
    }
}
