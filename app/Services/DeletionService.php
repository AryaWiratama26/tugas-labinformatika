<?php

namespace App\Services;

use App\Jobs\TrashDriveFiles;
use App\Models\LabClass;
use App\Models\Module;
use App\Models\Subject;
use App\Models\Submission;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Satu pintu untuk hapus data. Foreign key hanya menghapus baris database,
 * jadi berkas di Drive dan storage publik harus dikumpulkan sebelum baris hilang.
 */
class DeletionService
{
    /**
     * @param  array<int, int|string>  $ids
     */
    public function deleteSubjects(array $ids): void
    {
        $modules = Module::with('files')->whereIn('subject_id', $ids)->get();
        $submissions = Submission::whereIn('subject_id', $ids)
            ->orWhereIn('module_id', $modules->modelKeys())
            ->get();

        Subject::whereIn('id', $ids)->delete();

        $this->deleteModuleAssets($modules);
        $this->trashDriveFiles($submissions);
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function deleteModules(array $ids): void
    {
        $modules = Module::with('files')->whereIn('id', $ids)->get();
        $submissions = Submission::whereIn('module_id', $ids)->get();

        Module::whereIn('id', $ids)->delete();

        $this->deleteModuleAssets($modules);
        $this->trashDriveFiles($submissions);
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function deleteLabClasses(array $ids): void
    {
        $submissions = Submission::whereIn('lab_class_id', $ids)->get();

        LabClass::whereIn('id', $ids)->delete();

        $this->trashDriveFiles($submissions);
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function deleteSubmissions(array $ids): void
    {
        $submissions = Submission::whereIn('id', $ids)->get();

        Submission::whereIn('id', $ids)->delete();

        $this->trashDriveFiles($submissions);
    }

    /**
     * @param  Collection<int, Module>  $modules
     */
    private function deleteModuleAssets(Collection $modules): void
    {
        $paths = $modules
            ->flatMap(fn (Module $module) => [$module->image_path, ...$module->files->pluck('file_path')])
            ->filter()
            ->values()
            ->all();

        if ($paths !== []) {
            Storage::disk('public')->delete($paths);
        }
    }

    /**
     * @param  Collection<int, Submission>  $submissions
     */
    private function trashDriveFiles(Collection $submissions): void
    {
        $fileIds = [];

        foreach ($submissions as $submission) {
            if ($fileId = $submission->drive_file_id) {
                $fileIds[] = $fileId;
            } elseif ($submission->google_drive_id || $submission->file_path) {
                Log::warning('ID file Drive tidak dikenali, berkas harus dihapus manual', [
                    'submission_id' => $submission->id,
                    'file_path' => $submission->file_path,
                ]);
            }
        }

        if ($fileIds !== []) {
            TrashDriveFiles::dispatchAfterResponse($fileIds);
        }
    }
}
