<?php

namespace App\Imports\Rules;

use App\Data\ProductData;
use App\Imports\Contracts\ImportValidationRule;

/**
 * Handles discontinued products
 * - Identifies discontinued products from CSV data
 */
class DiscontinuedRule implements ImportValidationRule
{
    /**
     * @inheritDoc
     */
    public function passes(ProductData $product): bool
    {
        return $product->discontinued;
    }

    /**
     * @inheritDoc
     */
    public function getReason(ProductData $product): string
    {
        if(!$product->discontinued) {
            return 'not discontinued';
        }
        
        return '';
    }
}
