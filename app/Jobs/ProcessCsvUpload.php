<?php

namespace App\Jobs;

use App\Models\Product;
use App\Models\Upload;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProcessCsvUpload implements ShouldQueue
{
    use Queueable;

    public $upload;

    /**
     * Create a new job instance.
     */
    public function __construct(Upload $upload)
    {
        $this->upload = $upload;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            // Mark as processing
            $this->upload->update(['status' => 'processing']);

            // Read the CSV file
            $filePath = Storage::path($this->upload->storage_path);
            
            if (!file_exists($filePath)) {
                throw new \Exception('File not found: ' . $filePath);
            }

            $handle = fopen($filePath, 'r');
            
            if ($handle === false) {
                throw new \Exception('Could not open file');
            }

            // Read header row
            $header = fgetcsv($handle);
            
            if ($header === false || empty($header)) {
                throw new \Exception('Invalid CSV file: no header row');
            }

            // Clean UTF-8 in header
            $header = array_map([$this, 'cleanUtf8'], $header);

            // Expected columns (case-insensitive mapping)
            $expectedColumns = [
                'UNIQUE_KEY' => 'unique_key',
                'PRODUCT_TITLE' => 'product_title',
                'PRODUCT_DESCRIPTION' => 'product_description',
                'STYLE#' => 'style_no',
                'SANMAR_MAINFRAME_COLOR' => 'sanmar_mainframe_color',
                'SIZE' => 'size',
                'COLOR_NAME' => 'color_name',
                'PIECE_PRICE' => 'piece_price',
            ];

            // Map CSV columns to database columns
            $columnMap = [];
            foreach ($header as $index => $col) {
                $col = trim($col);
                foreach ($expectedColumns as $expected => $dbCol) {
                    if (strcasecmp($col, $expected) === 0) {
                        $columnMap[$index] = $dbCol;
                        break;
                    }
                }
            }

            $totalRows = 0;
            $processedRows = 0;
            $batchSize = 100;
            $batch = [];

            // Process CSV rows
            while (($row = fgetcsv($handle)) !== false) {
                $totalRows++;

                // Clean UTF-8 in all fields
                $row = array_map([$this, 'cleanUtf8'], $row);

                // Map row data to database columns
                $data = [];
                foreach ($columnMap as $index => $dbCol) {
                    $data[$dbCol] = isset($row[$index]) ? trim($row[$index]) : null;
                }

                // Skip if unique_key is missing
                if (empty($data['unique_key'])) {
                    continue;
                }

                // Add to batch
                $batch[] = $data;

                // Process batch when it reaches batch size
                if (count($batch) >= $batchSize) {
                    $this->upsertBatch($batch);
                    $processedRows += count($batch);
                    $batch = [];

                    // Update progress
                    $this->upload->update(['processed_rows' => $processedRows, 'total_rows' => $totalRows]);
                }
            }

            // Process remaining batch
            if (count($batch) > 0) {
                $this->upsertBatch($batch);
                $processedRows += count($batch);
            }

            fclose($handle);

            // Mark as completed
            $this->upload->update([
                'status' => 'completed',
                'total_rows' => $totalRows,
                'processed_rows' => $processedRows,
            ]);

        } catch (\Exception $e) {
            Log::error('CSV processing failed', [
                'upload_id' => $this->upload->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $this->upload->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Upsert a batch of products
     */
    private function upsertBatch(array $batch): void
    {
        Product::upsert(
            $batch,
            ['unique_key'], // Unique key column
            ['product_title', 'product_description', 'style_no', 'sanmar_mainframe_color', 'size', 'color_name', 'piece_price'] // Columns to update
        );
    }

    /**
     * Clean non-UTF-8 characters from string
     */
    private function cleanUtf8(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }

        // Remove any invalid UTF-8 characters
        $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
        
        // Remove non-printable characters except newlines, tabs, and spaces
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text);

        return $text;
    }
}
