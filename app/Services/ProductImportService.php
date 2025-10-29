<?php

namespace App\Services;

use App\Data\ProductData;
use App\Models\Product;
use App\Imports\Rules\PriceValidationRule;
use App\Imports\Rules\StockValidationRule;
use App\Imports\Rules\DiscontinuedRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Pipeline\Pipeline;
use Exception;

/**
 * Product import service with validation rules
 */
class ProductImportService
{
    private array $report = [
        'processed' => 0,
        'successful' => 0,
        'skipped' => 0,
        'errors' => [],
    ];

    private bool $testMode = false;

    public function __construct(
        private PriceValidationRule $priceRule,
        private StockValidationRule $stockRule,
        private DiscontinuedRule $discontinuedRule
    ) {
    }

    /**
     * Enable test mode (no database changes)
     */
    public function setTestMode(bool $testMode): self
    {
        $this->testMode = $testMode;
        return $this;
    }

    /**
     * Process single product through validation pipeline
     */
    public function processProduct(ProductData $productData, int $rowNumber): void
    {
        $this->report['processed']++;

        try {
            if (!$this->validateProduct($productData)) {
                return;
            }

            /**
             * Pipeline pattern: passes product through validation rules
             * Returns null if validation fails, which stops the chain
             */
            $result = app(Pipeline::class)
                ->send($productData)
                ->through([
                    fn($data, $next) => $this->checkPriceSpecification($data, $next),
                    fn($data, $next) => $this->checkStockSpecification($data, $next),
                    fn($data, $next) => $this->processDiscontinued($data, $next),
                ])
                ->then(fn($data) => $data !== null ? $this->saveProduct($data) : false);

            if ($result === true) {
                $this->report['successful']++;
            }
        } catch (Exception $e) {
            $this->report['errors'][] = [
                'row' => $rowNumber,
                'code' => $productData->code,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Validate required product fields
     */
    private function validateProduct(ProductData $productData): bool
    {
        if (empty($productData->code)) {
            $this->report['skipped']++;
            $this->report['errors'][] = [
                'code' => '',
                'message' => 'Product code is empty',
            ];
            return false;
        }

        if (empty($productData->name)) {
            $this->report['skipped']++;
            $this->report['errors'][] = [
                'code' => $productData->code,
                'message' => 'Product name is empty',
            ];
            return false;
        }

        return true;
    }

    /**
     * Pipeline step: validate price rules
     * Returns null to stop pipeline if validation fails
     */
    private function checkPriceSpecification(ProductData $data, $next)
    {
        if (!$this->priceRule->passes($data)) {
            $this->report['skipped']++;
            $this->report['errors'][] = [
                'code' => $data->code,
                'message' => $this->priceRule->getReason($data),
            ];
            return null;
        }

        return $next($data);
    }

    /**
     * Pipeline step: validate stock rules
     * Returns null to stop pipeline if validation fails
     */
    private function checkStockSpecification(ProductData $data, $next)
    {
        if (!$this->stockRule->passes($data)) {
            $this->report['skipped']++;
            $this->report['errors'][] = [
                'code' => $data->code,
                'message' => $this->stockRule->getReason($data),
            ];
            return null;
        }

        return $next($data);
    }

    /**
     * Pipeline step: process discontinued products
     */
    private function processDiscontinued(ProductData $data, $next)
    {
        return $next($data);
    }

    /**
     * Save product to database with transaction
     * Skips in test mode
     */
    private function saveProduct(ProductData $data): bool
    {
        if ($this->testMode) {
            return true;
        }

        try {
            DB::transaction(function () use ($data) {
                Product::updateOrCreate(
                    ['strProductCode' => $data->code],
                    [
                        'strProductName' => $data->name,
                        'strProductDesc' => $data->desc,
                        'price' => $data->price,
                        'stock' => $data->stock,
                        'dtmAdded' => now(),
                        'dtmDiscontinued' => $this->discontinuedRule->passes($data) ? now() : null,
                    ]
                );
            });

            return true;
        } catch (Exception $e) {
            throw new Exception("Failed to save product: " . $e->getMessage());
        }
    }

    /**
     * Get import report with statistics
     */
    public function getReport(): array
    {
        return $this->report;
    }

    /**
     * Reset report counters and errors
     */
    public function resetReport(): void
    {
        $this->report = [
            'processed' => 0,
            'successful' => 0,
            'skipped' => 0,
            'errors' => [],
        ];
    }
}
