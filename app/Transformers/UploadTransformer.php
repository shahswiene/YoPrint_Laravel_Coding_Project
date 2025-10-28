<?php

namespace App\Transformers;

use App\Models\Upload;
use League\Fractal\TransformerAbstract;

class UploadTransformer extends TransformerAbstract
{
    public function transform(Upload $upload)
    {
        return [
            'id' => $upload->id,
            'filename' => $upload->original_filename,
            'status' => $upload->status,
            'progress' => [
                'total' => $upload->total_rows,
                'processed' => $upload->processed_rows,
                'percentage' => $upload->total_rows > 0 
                    ? round(($upload->processed_rows / $upload->total_rows) * 100, 2) 
                    : 0,
            ],
            'uploaded_at' => $upload->created_at->toIso8601String(),
            'uploaded_at_human' => $upload->created_at->diffForHumans(),
            'error' => $upload->error_message,
        ];
    }
}
