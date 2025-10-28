<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Upload extends Model
{
    protected $fillable = [
        'original_filename',
        'storage_path',
        'checksum',
        'status',
        'total_rows',
        'processed_rows',
        'error_message',
    ];
}
