<?php

namespace App\Services;

use App\Data\ProductData;

/**
 * Context for product import pipeline
 * Stores state and flags during import process
 */
class ProductImportContext
{
    public bool $shouldSkip = false;
    public ?string $skipReason = null;
    public bool $success = false;
    public ?string $error = null;
    
    public function __construct(
        public ProductData $productData
    ) {
    }
    
    /**
     * Mark product for skipping
     */
    public function skip(string $reason): void
    {
        $this->shouldSkip = true;
        $this->skipReason = $reason;
    }
    
    /**
     * Mark import as failed
     */
    public function fail(string $error): void
    {
        $this->error = $error;
    }
    
    /**
     * Mark import as successful
     */
    public function success(): void
    {
        $this->success = true;
    }
}
