<?php

namespace App\Imports;

use App\Data\ProductData;
use App\Services\ProductImportService;
use Illuminate\Console\Command;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Row;

/**
 * Excel import handler for products
 * Processes CSV row by row with chunking
 */
class ProductImport implements OnEachRow, WithChunkReading
{
    private bool $isFirstRow = true;
    
    public function __construct(
        private ProductImportService $importService,
        private bool $testMode,
        private ?Command $command = null
    ) {
    }
    
    /**
     * Process each row from CSV
     */
    public function onRow(Row $row): void
    {
        try {
            if ($this->isFirstRow) {
                $this->isFirstRow = false;
                $rowArray = $row->toArray();
                if (isset($rowArray[0]) && strtoupper(trim($rowArray[0])) === 'PRODUCT CODE') {
                    return;
                }
            }
            
            $rowArray = $row->toArray();
            
            if (empty($rowArray)) {
                return;
            }
            
            /**
             * Map array indices to named keys for ProductData
             */
            $data = [
                'Product Code' => trim($rowArray[0] ?? ''),
                'Product Name' => trim($rowArray[1] ?? ''),
                'Product Description' => trim($rowArray[2] ?? ''),
                'Stock' => $rowArray[3] ?? 0,
                'Cost in GBP' => $rowArray[4] ?? 0,
                'Discontinued' => trim($rowArray[5] ?? ''),
            ];
            
            if (strtoupper(trim($data['Product Code'])) === 'PRODUCT CODE') {
                return;
            }
            
            $productData = ProductData::fromCsvRow($data);
            
            $this->importService->processProduct($productData, $row->getIndex());
        } catch (\Exception $e) {
            if ($this->command) {
                $this->command->warn("Error processing row: " . $e->getMessage());
            }
        }
    }
    
    /**
     * Process 100 rows at a time for memory efficiency
     */
    public function chunkSize(): int
    {
        return 100;
    }
}
