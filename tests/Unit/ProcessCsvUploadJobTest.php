<?php

namespace Tests\Unit;

use App\Jobs\ProcessCsvUpload;
use App\Models\Product;
use App\Models\Upload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProcessCsvUploadJobTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    /** @test */
    public function it_processes_csv_and_creates_products()
    {
        // Create test CSV
        $csvContent = "UNIQUE_KEY,PRODUCT_TITLE,PRODUCT_DESCRIPTION,STYLE#,SANMAR_MAINFRAME_COLOR,SIZE,COLOR_NAME,PIECE_PRICE\n";
        $csvContent .= "TEST001,Test Product,Test Description,STY001,Blue,L,Navy Blue,25.99\n";
        $csvContent .= "TEST002,Another Product,Another Description,STY002,Red,M,Crimson Red,19.99\n";

        Storage::put('uploads/test.csv', $csvContent);

        $upload = Upload::create([
            'original_filename' => 'test.csv',
            'storage_path' => 'uploads/test.csv',
            'checksum' => hash('sha256', $csvContent),
            'status' => 'queued',
        ]);

        // Process the job
        $job = new ProcessCsvUpload($upload);
        $job->handle();

        // Assert products were created
        $this->assertDatabaseCount('products', 2);
        
        $this->assertDatabaseHas('products', [
            'unique_key' => 'TEST001',
            'product_title' => 'Test Product',
            'piece_price' => '25.99',
        ]);

        $this->assertDatabaseHas('products', [
            'unique_key' => 'TEST002',
            'product_title' => 'Another Product',
            'piece_price' => '19.99',
        ]);

        // Assert upload status updated
        $upload->refresh();
        $this->assertEquals('completed', $upload->status);
        $this->assertEquals(2, $upload->total_rows);
        $this->assertEquals(2, $upload->processed_rows);
    }

    /** @test */
    public function it_upserts_products_on_duplicate_unique_key()
    {
        // Create existing product
        Product::create([
            'unique_key' => 'TEST001',
            'product_title' => 'Old Title',
            'product_description' => 'Old Description',
            'style_number' => 'STY001',
            'sanmar_mainframe_color' => 'Blue',
            'size' => 'L',
            'color_name' => 'Navy Blue',
            'piece_price' => '20.00',
        ]);

        // Upload CSV with updated price
        $csvContent = "UNIQUE_KEY,PRODUCT_TITLE,PRODUCT_DESCRIPTION,STYLE#,SANMAR_MAINFRAME_COLOR,SIZE,COLOR_NAME,PIECE_PRICE\n";
        $csvContent .= "TEST001,Test Product,Test Description,STY001,Blue,L,Navy Blue,25.99\n";

        Storage::put('uploads/test.csv', $csvContent);

        $upload = Upload::create([
            'original_filename' => 'test.csv',
            'storage_path' => 'uploads/test.csv',
            'checksum' => hash('sha256', $csvContent),
            'status' => 'queued',
        ]);

        $job = new ProcessCsvUpload($upload);
        $job->handle();

        // Assert only one product exists (updated, not duplicated)
        $this->assertDatabaseCount('products', 1);
        
        $product = Product::where('unique_key', 'TEST001')->first();
        $this->assertEquals('Test Product', $product->product_title);
        $this->assertEquals('25.99', $product->piece_price);
    }

    /** @test */
    public function it_cleans_utf8_characters()
    {
        $csvContent = "UNIQUE_KEY,PRODUCT_TITLE,PRODUCT_DESCRIPTION,STYLE#,SANMAR_MAINFRAME_COLOR,SIZE,COLOR_NAME,PIECE_PRICE\n";
        $csvContent .= "TEST001,Product™ with © symbols,Description with • bullets,STY001,Blue,L,Navy Blue,25.99\n";

        Storage::put('uploads/test.csv', $csvContent);

        $upload = Upload::create([
            'original_filename' => 'test.csv',
            'storage_path' => 'uploads/test.csv',
            'checksum' => hash('sha256', $csvContent),
            'status' => 'queued',
        ]);

        $job = new ProcessCsvUpload($upload);
        $job->handle();

        $product = Product::first();
        $this->assertNotNull($product);
        // Should have cleaned special characters
        $this->assertStringNotContainsString('�', $product->product_title ?? '');
    }

    /** @test */
    public function it_handles_empty_csv_gracefully()
    {
        $csvContent = "UNIQUE_KEY,PRODUCT_TITLE,PRODUCT_DESCRIPTION,STYLE#,SANMAR_MAINFRAME_COLOR,SIZE,COLOR_NAME,PIECE_PRICE\n";

        Storage::put('uploads/test.csv', $csvContent);

        $upload = Upload::create([
            'original_filename' => 'test.csv',
            'storage_path' => 'uploads/test.csv',
            'checksum' => hash('sha256', $csvContent),
            'status' => 'queued',
        ]);

        $job = new ProcessCsvUpload($upload);
        $job->handle();

        $this->assertDatabaseCount('products', 0);
        
        $upload->refresh();
        $this->assertEquals('completed', $upload->status);
        $this->assertEquals(0, $upload->total_rows);
    }

    /** @test */
    public function it_marks_upload_as_failed_on_error()
    {
        $upload = Upload::create([
            'original_filename' => 'nonexistent.csv',
            'storage_path' => 'uploads/nonexistent.csv',
            'checksum' => hash('sha256', 'test'),
            'status' => 'queued',
        ]);

        $job = new ProcessCsvUpload($upload);
        
        try {
            $job->handle();
        } catch (\Exception $e) {
            // Expected to fail
        }

        $upload->refresh();
        $this->assertEquals('failed', $upload->status);
        $this->assertNotNull($upload->error_message);
    }
}
