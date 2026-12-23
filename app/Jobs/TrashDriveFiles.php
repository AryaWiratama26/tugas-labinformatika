<?php

namespace App\Jobs;

use App\Contracts\DriveUploader;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;

/**
 * Dijalankan setelah respons terkirim (dispatchAfterResponse), jadi tidak butuh queue worker.
 * Kegagalan dicatat per file supaya sisa berkas di Drive bisa dibersihkan manual.
 */
class TrashDriveFiles
{
    use Dispatchable;

    /**
     * @param  array<int, string>  $fileIds
     */
    public function __construct(public array $fileIds) {}

    public function handle(DriveUploader $drive): void
    {
        foreach ($this->fileIds as $fileId) {
            try {
                $drive->trash($fileId);
            } catch (\Throwable $e) {
                Log::error('Gagal memindahkan file Drive ke Sampah', [
                    'drive_file_id' => $fileId,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
