<?php

namespace App\Services;

use App\Contracts\DriveUploader;
use App\Exceptions\SubmissionRejectedException;
use App\Jobs\TrashDriveFiles;
use App\Models\LabClass;
use App\Models\Module;
use App\Models\Subject;
use App\Models\Submission;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class SubmissionService
{
    /** Jenis file tugas yang diterima. Teks "Maks. 20MB (...)" di lang/ harus ikut diubah. */
    public const FILE_TYPES = 'pdf,zip,docx';

    public const FILE_RULES = 'required|file|max:20480|extensions:'.self::FILE_TYPES.'|mimes:'.self::FILE_TYPES;

    public function __construct(
        private DriveUploader $uploader,
        private GroupService $groups,
    ) {}

    public static function inputRules(): array
    {
        return array_merge([
            'subject_id' => 'required|exists:subjects,id',
            'module_id' => 'required|exists:modules,id',
            'lab_class_id' => 'required|exists:lab_classes,id',
            'student_name' => 'required|string|max:255',
            'student_nim' => 'required|string|max:50',
            'assignment_file' => self::FILE_RULES,
        ], GroupService::inputRules());
    }

    public function create(array $data, UploadedFile $file): Submission
    {
        $subject = Subject::findOrFail($data['subject_id']);
        $module = Module::findOrFail($data['module_id']);
        $labClass = LabClass::findOrFail($data['lab_class_id']);

        if ((int) $module->subject_id !== (int) $subject->id) {
            throw new SubmissionRejectedException('Modul yang dipilih tidak termasuk dalam mata kuliah tersebut.');
        }

        foreach ([['mata kuliah', $subject], ['modul', $module], ['kelas', $labClass]] as [$label, $model]) {
            if ($model->is_hidden) {
                throw new SubmissionRejectedException("Maaf, {$label} tersebut sudah diarsipkan dan tidak menerima pengumpulan lagi.");
            }
        }

        if ($module->is_expired) {
            throw new SubmissionRejectedException("Pengumpulan tugas untuk modul \"{$module->name}\" sudah ditutup karena tenggat waktu telah berakhir.");
        }

        // Diperiksa sebelum unggah supaya isian yang salah tidak meninggalkan berkas di Drive
        $group = $this->groups->resolve($module, $data);

        $fileName = $this->buildFileName($data['student_nim'], $subject, $module, $file, $group['name'] ?? null);

        $uploaded = $this->uploader->upload(
            $file,
            [$subject->name, $module->name, $labClass->name],
            $fileName
        );

        $attributes = [
            'subject_id' => $subject->id,
            'module_id' => $module->id,
            'lab_class_id' => $labClass->id,
            'student_name' => $data['student_name'],
            'student_nim' => $data['student_nim'],
            'file_name' => $fileName,
            'file_path' => $uploaded['path'],
            'google_drive_id' => $uploaded['url'],
            'file_size' => $file->getSize(),
        ];

        try {
            return $this->store($module, $data, $attributes);
        } catch (\Throwable $e) {
            TrashDriveFiles::dispatchAfterResponse([$uploaded['id']]);

            throw $e;
        }
    }

    private function store(Module $module, array $data, array $attributes): Submission
    {
        return DB::transaction(function () use ($module, $data, $attributes) {
            // Unggah bisa berlangsung beberapa detik. Kunci modul lalu periksa ulang, supaya dua
            // kelompok yang mengirim bersamaan tidak sama-sama memakai NIM yang sama.
            $locked = Module::whereKey($module->id)->lockForUpdate()->firstOrFail();
            $group = $this->groups->resolve($locked, $data);

            if ($group === null) {
                return Submission::create($attributes);
            }

            $submission = Submission::create([
                'student_nim' => $group['members'][0]['nim'],
                'group_key' => $group['key'],
                'group_name' => $group['name'],
            ] + $attributes);
            $submission->members()->createMany($group['members']);

            return $submission;
        });
    }

    private function buildFileName(string $nim, Subject $subject, Module $module, UploadedFile $file, ?string $groupName): string
    {
        $sanitize = fn (string $value): string => preg_replace('/[^A-Za-z0-9_-]/', '', str_replace(' ', '', $value));

        $extension = strtolower($file->getClientOriginalExtension());

        $prefix = $groupName !== null ? $sanitize($groupName) : '';

        return ($prefix !== '' ? $prefix.'_' : '')
            .$sanitize($nim)
            .'_'.$sanitize($module->name)
            .'_'.$sanitize($subject->code ?? $subject->name)
            .'_'.time()
            .($extension !== '' ? '.'.$extension : '');
    }
}
