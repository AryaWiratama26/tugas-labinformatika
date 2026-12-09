<?php

namespace App\Services;

use App\Models\Module;
use App\Models\ModuleFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ModuleFileService
{
    public const MAX_FILES = 5;

    public const MAX_FILE_KB = 20480;

    public const MAX_TOTAL_KB = 51200;

    public const MIMES = 'pdf,doc,docx,ppt,pptx,xls,xlsx,zip,rar,png,jpg,jpeg,webp,txt';

    public static function rules(): array
    {
        return [
            'files' => 'nullable|array|max:'.self::MAX_FILES,
            'files.*' => 'file|max:'.self::MAX_FILE_KB.'|mimes:'.self::MIMES,
            'remove_files' => 'nullable|array',
            'remove_files.*' => 'integer',
        ];
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    public function store(Module $module, array $files): void
    {
        if (empty($files)) {
            return;
        }

        $totalKb = collect($files)->sum(fn (UploadedFile $file) => (int) ceil($file->getSize() / 1024));

        if ($totalKb > self::MAX_TOTAL_KB) {
            throw ValidationException::withMessages([
                'files' => 'Total ukuran file maksimal 50MB per simpan.',
            ]);
        }

        foreach ($files as $file) {
            $path = $file->store('module-files', 'public');

            $module->files()->create([
                'original_name' => $file->getClientOriginalName(),
                'file_path' => $path,
                'mime_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
            ]);
        }
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function removeByIds(Module $module, array $ids): void
    {
        if (empty($ids)) {
            return;
        }

        $module->files()->whereIn('id', $ids)->get()->each(fn (ModuleFile $file) => $this->delete($file));
    }

    public function delete(ModuleFile $file): void
    {
        Storage::disk('public')->delete($file->file_path);
        $file->delete();
    }

    public function deleteAll(Module $module): void
    {
        $module->files()->get()->each(fn (ModuleFile $file) => $this->delete($file));
    }
}
