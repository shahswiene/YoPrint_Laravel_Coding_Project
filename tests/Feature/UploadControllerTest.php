<?php

namespace Tests\Feature;

use App\Models\Upload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Queue::fake();
    }

    /** @test */
    public function it_displays_upload_page()
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertViewIs('uploads.index');
        $response->assertViewHas('uploads');
    }

    /** @test */
    public function it_uploads_csv_file_successfully()
    {
        $file = UploadedFile::fake()->create('test.csv', 100, 'text/csv');

        $response = $this->post('/upload', [
            'csv_file' => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        
        $this->assertDatabaseHas('uploads', [
            'original_filename' => 'test.csv',
            'status' => 'queued',
        ]);

        Storage::disk('local')->assertExists('uploads/' . $file->hashName());
    }

    /** @test */
    public function it_validates_file_is_required()
    {
        $response = $this->post('/upload', [
            'csv_file' => null,
        ]);

        $response->assertSessionHasErrors('csv_file');
    }

    /** @test */
    public function it_validates_file_type()
    {
        $file = UploadedFile::fake()->create('test.pdf', 100, 'application/pdf');

        $response = $this->post('/upload', [
            'csv_file' => $file,
        ]);

        $response->assertSessionHasErrors('csv_file');
    }

    /** @test */
    public function it_validates_file_size_limit()
    {
        $file = UploadedFile::fake()->create('large.csv', 52000, 'text/csv'); // >50MB

        $response = $this->post('/upload', [
            'csv_file' => $file,
        ]);

        $response->assertSessionHasErrors('csv_file');
    }

    /** @test */
    public function it_allows_uploading_same_file_multiple_times()
    {
        $file1 = UploadedFile::fake()->create('test.csv', 100, 'text/csv');
        $file2 = UploadedFile::fake()->create('test.csv', 100, 'text/csv');

        // First upload
        $this->post('/upload', ['csv_file' => $file1]);
        $this->assertDatabaseCount('uploads', 1);

        // Second upload - should allow
        $this->post('/upload', ['csv_file' => $file2]);
        $this->assertDatabaseCount('uploads', 2);
    }

    /** @test */
    public function it_dispatches_processing_job()
    {
        $file = UploadedFile::fake()->create('test.csv', 100, 'text/csv');

        $this->post('/upload', ['csv_file' => $file]);

        Queue::assertPushed(\App\Jobs\ProcessCsvUpload::class);
    }

    /** @test */
    public function it_returns_upload_status_as_json()
    {
        Upload::create([
            'original_filename' => 'test.csv',
            'storage_path' => 'uploads/test.csv',
            'checksum' => hash('sha256', 'test'),
            'status' => 'completed',
        ]);

        $response = $this->getJson('/api/uploads/status');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'filename',
                    'status',
                    'progress',
                    'uploaded_at',
                ]
            ]
        ]);
    }

    /** @test */
    public function it_calculates_checksum_for_uploaded_file()
    {
        $file = UploadedFile::fake()->create('test.csv', 100, 'text/csv');

        $this->post('/upload', ['csv_file' => $file]);

        $upload = Upload::first();
        $this->assertNotNull($upload->checksum);
        $this->assertEquals(64, strlen($upload->checksum)); // SHA-256 length
    }
}
