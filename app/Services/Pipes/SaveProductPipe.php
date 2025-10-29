<?php

namespace App\Services\Pipes;

use App\Models\Product;
use App\Services\ProductImportContext;
use App\Imports\Rules\DiscontinuedRule;
use Closure;

/**
 * Pipeline: save product to database
 */
class SaveProductPipe
{
    public function __construct(
        private DiscontinuedRule $discontinuedRule,
        private bool $testMode = false
    ) {
    }
    
    /**
     * Save product or skip if marked for skipping
     */
    public function handle(ProductImportContext $context, Closure $next): ProductImportContext
    {
        if ($context->shouldSkip) {
            return $next($context);
        }
        
        if ($this->testMode) {
            $context->success();
            return $next($context);
        }
        
        try {
            $productAttributes = [
                'strProductName' => $context->productData->name,
                'strProductDesc' => $context->productData->desc,
                'strProductCode' => $context->productData->code,
                'price' => $context->productData->price,
                'stock' => $context->productData->stock,
                'dtmAdded' => now(),
            ];
            
            if ($this->discontinuedRule->passes($context->productData)) {
                $productAttributes['dtmDiscontinued'] = now();
            }
            
            Product::updateOrCreate(
                ['strProductCode' => $context->productData->code],
                $productAttributes
            );
            
            $context->success();
        } catch (\Exception $e) {
            $context->fail($e->getMessage());
        }
        
        return $next($context);
    }
}
