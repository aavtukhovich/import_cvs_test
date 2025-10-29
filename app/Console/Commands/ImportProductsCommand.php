<?php

namespace App\Console\Commands;

use App\Data\ProductData;
use App\Services\ProductImportService;
use Illuminate\Console\Command;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Exception;

/**
 * Import products from CSV file
 */
class ImportProductsCommand extends Command
{
    protected $signature = 'products:import {file : Path to CSV file} {--test : Run in test mode without saving to database}';

    protected $description = 'Import products from CSV file';

    /**
     * Execute the console command
     */
    public function handle(ProductImportService $importService): int
    {
        $filePath = $this->argument('file');
        $testMode = $this->option('test');

        if (!file_exists($filePath)) {
            $this->error("File not found: {$filePath}");
            return Command::FAILURE;
        }

        if ($testMode) {
            $this->info('Running in TEST mode - no data will be saved to database');
            $importService->setTestMode(true);
        }

        $this->info('Starting import...');

        try {
            /**
             * Anonymous class implements Excel interfaces
             * WithHeadingRow converts first row to array keys
             */
            $data = Excel::toArray(new class implements ToArray, WithHeadingRow {
                public function array(array $array): array
                {
                    return $array;
                }
            }, $filePath);

            $rowNumber = 1;
            
            foreach ($data[0] as $row) {
                $rowNumber++;
                
                try {
                    $productData = ProductData::fromCsvRow($row);
                    
                    $importService->processProduct($productData, $rowNumber);
                    
                } catch (Exception $e) {
                    $this->warn("Error processing row {$rowNumber}: " . $e->getMessage());
                    continue;
                }
            }

            $report = $importService->getReport();
            $this->displayReport($report, $testMode);

            return Command::SUCCESS;

        } catch (Exception $e) {
            $this->error('Import failed: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }

    /**
     * Display import report with statistics and errors
     */
    private function displayReport(array $report, bool $testMode): void
    {
        $this->newLine();
        $this->info('--- Import Report' . ($testMode ? ' [TEST MODE]' : '') . ' ---');
        $this->newLine();

        $this->line("Processed: {$report['processed']}");
        $this->line("Successful: {$report['successful']}");
        $this->line("Skipped: {$report['skipped']}");
        
        if (!empty($report['errors'])) {
            $this->newLine();
            $this->warn('Errors and Skipped Items:');
            $this->newLine();
            
            foreach ($report['errors'] as $error) {
                $row = isset($error['row']) ? " (Row {$error['row']})" : '';
                $code = $error['code'] ? "[{$error['code']}]" : '[No Code]';
                $this->line("  {$code}{$row}: {$error['message']}");
            }
        }

        $this->newLine();
        
        $this->info('--- End of Report ---');
        $this->newLine();
    }
}
