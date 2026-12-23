<?php

namespace App\Services;

use App\Contracts\DriveUploader;
use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Illuminate\Http\UploadedFile;
use RuntimeException;

class GoogleDriveUploader implements DriveUploader
{
    private ?Drive $service = null;

    public function upload(UploadedFile $file, array $folders, string $fileName): array
    {
        $service = $this->service();
        $parentId = (string) config('filesystems.disks.google.folder');

        if ($parentId === '') {
            throw new RuntimeException('Folder Google Drive belum dikonfigurasi.');
        }

        foreach ($folders as $folder) {
            $parentId = $this->getOrCreateFolder($service, $parentId, $folder);
        }

        $metadata = new DriveFile([
            'name' => $fileName,
            'parents' => [$parentId],
        ]);

        $uploaded = $service->files->create($metadata, [
            'data' => file_get_contents($file->getRealPath()),
            'mimeType' => $file->getMimeType() ?? 'application/octet-stream',
            'uploadType' => 'multipart',
            'fields' => 'id, webViewLink',
        ]);

        $fileId = $uploaded->getId();
        $url = $uploaded->getWebViewLink()
            ? str_replace('/view', '/preview', $uploaded->getWebViewLink())
            : "https://drive.google.com/file/d/{$fileId}/preview";

        return [
            'id' => $fileId,
            'url' => $url,
            'path' => implode('/', array_merge($folders, [$fileName])),
        ];
    }

    public function trash(string $fileId): void
    {
        $this->service()->files->update($fileId, new DriveFile(['trashed' => true]), ['fields' => 'id']);
    }

    private function service(): Drive
    {
        if ($this->service === null) {
            $client = new Client;
            $client->setClientId(config('filesystems.disks.google.clientId'));
            $client->setClientSecret(config('filesystems.disks.google.clientSecret'));
            $client->refreshToken(config('filesystems.disks.google.refreshToken'));

            $this->service = new Drive($client);
        }

        return $this->service;
    }

    private function getOrCreateFolder(Drive $service, string $parentId, string $folderName): string
    {
        $safeName = str_replace(['\\', "'"], ['\\\\', "\\'"], $folderName);
        $query = "name='{$safeName}' and '{$parentId}' in parents "
            ."and mimeType='application/vnd.google-apps.folder' and trashed=false";

        $results = $service->files->listFiles([
            'q' => $query,
            'fields' => 'files(id, name)',
            'spaces' => 'drive',
        ]);

        $files = $results->getFiles();
        if (! empty($files)) {
            return $files[0]->getId();
        }

        $metadata = new DriveFile([
            'name' => $folderName,
            'mimeType' => 'application/vnd.google-apps.folder',
            'parents' => [$parentId],
        ]);
        $folder = $service->files->create($metadata, ['fields' => 'id']);

        return $folder->getId();
    }
}
