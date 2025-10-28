<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

// Update stuck uploads
DB::table('uploads')
    ->where('status', 'queued')
    ->update([
        'status' => 'failed',
        'error_message' => 'Queue system was reconfigured. Please re-upload your file.',
        'updated_at' => now()
    ]);

echo "Updated " . DB::table('uploads')->where('status', 'failed')->count() . " stuck uploads to failed status.\n";
echo "Please upload your CSV files again - the queue is now ready!\n";
