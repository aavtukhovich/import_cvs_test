<?php

namespace App\Services\Pipes;

use App\Services\ProductImportContext;
use App\Imports\Rules\PriceValidationRule;
use Closure;

/**
 * Pipeline: validate product price
 */
class ValidatePricePipe
{
    public function __construct(
        private PriceValidationRule $priceRule
    ) {
    }
    
    /**
     * Validate price and mark for skipping if fails
     */
    public function handle(ProductImportContext $context, Closure $next): ProductImportContext
    {
        if (!$this->priceRule->passes($context->productData)) {
            $context->skip($this->priceRule->getReason($context->productData));
            return $context;
        }
        
        return $next($context);
    }
}
