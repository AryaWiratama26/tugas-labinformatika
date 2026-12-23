<?php

namespace App\Contracts;

use Illuminate\Http\UploadedFile;

interface DriveUploader
{
    /**
     * Upload a file into a nested folder path, creating folders as needed.
     *
     * @param  array<int, string>  $folders  folder names from root to leaf
     * @return array{id: string, url: string, path: string}
     */
    public function upload(UploadedFile $file, array $folders, string $fileName): array;

    /**
     * Move a file to the Drive trash.
     */
    public function trash(string $fileId): void;
}
