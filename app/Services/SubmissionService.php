<?php

namespace App\Services;

use App\Contracts\DriveUploader;
use App\Exceptions\SubmissionRejectedException;
use App\Models\LabClass;
use App\Models\Module;
use App\Models\Subject;
use App\Models\Submission;
use Illuminate\Http\UploadedFile;

class SubmissionService
{
    /** Jenis file tugas yang diterima. Teks "Maks. 20MB (...)" di lang/ harus ikut diubah. */
    public const FILE_TYPES = 'pdf,zip,docx';

    public const FILE_RULES = 'required|file|max:20480|extensions:'.self::FILE_TYPES.'|mimes:'.self::FILE_TYPES;

    public function __construct(private DriveUploader $uploader) {}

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

        $fileName = $this->buildFileName($data['student_nim'], $subject, $module, $file);

        $uploaded = $this->uploader->upload(
            $file,
            [$subject->name, $module->name, $labClass->name],
            $fileName
        );

        return Submission::create([
            'subject_id' => $subject->id,
            'module_id' => $module->id,
            'lab_class_id' => $labClass->id,
            'student_name' => $data['student_name'],
            'student_nim' => $data['student_nim'],
            'file_name' => $fileName,
            'file_path' => $uploaded['path'],
            'google_drive_id' => $uploaded['url'],
            'file_size' => $file->getSize(),
        ]);
    }

    private function buildFileName(string $nim, Subject $subject, Module $module, UploadedFile $file): string
    {
        $sanitize = fn (string $value): string => preg_replace('/[^A-Za-z0-9_-]/', '', str_replace(' ', '', $value));

        $extension = strtolower($file->getClientOriginalExtension());

        return $sanitize($nim)
            .'_'.$sanitize($module->name)
            .'_'.$sanitize($subject->code ?? $subject->name)
            .'_'.time()
            .($extension !== '' ? '.'.$extension : '');
    }
}
