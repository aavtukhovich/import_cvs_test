<?php

namespace App\Imports\Contracts;

use App\Data\ProductData;

/**
 * Contract for product import validation rules
 */
interface ImportValidationRule
{
    public function passes(ProductData $product): bool;

    public function getReason(ProductData $product): string;
}
