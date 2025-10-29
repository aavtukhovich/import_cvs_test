<?php

namespace App\Services\Pipes;

use App\Services\ProductImportContext;
use Closure;

/**
 * Pipeline: process discontinued products
 */
class ProcessDiscontinuedPipe
{
    public function handle(ProductImportContext $context, Closure $next): ProductImportContext
    {
        return $next($context);
    }
}
