<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessCsvUpload;
use App\Models\Upload;
use App\Transformers\UploadTransformer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use League\Fractal\Manager;
use League\Fractal\Resource\Collection;

class UploadController extends Controller
{
    public function index()
    {
        $uploads = Upload::latest()->get();
        return view('uploads.index', compact('uploads'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:51200', // 50MB max
        ]);

        $file = $request->file('csv_file');
        $originalFilename = $file->getClientOriginalName();
        
        // Calculate checksum for tracking (not blocking)
        $checksum = hash_file('sha256', $file->getPathname());
        
        // Store the file (always allow upload - idempotency is at product level via UPSERT)
        $storagePath = $file->store('uploads');
        
        // Create upload record
        $upload = Upload::create([
            'original_filename' => $originalFilename,
            'storage_path' => $storagePath,
            'checksum' => $checksum,
            'status' => 'queued',
        ]);
        
        // Dispatch job to process the CSV
        ProcessCsvUpload::dispatch($upload);
        
        return back()->with('success', 'File uploaded successfully and is being processed.');
    }

    public function status()
    {
        $uploads = Upload::latest()->get();
        
        // Use Fractal transformer for API response (bonus feature)
        $fractal = new Manager();
        $resource = new Collection($uploads, new UploadTransformer());
        $data = $fractal->createData($resource)->toArray();
        
        return response()->json($data);
    }
}
