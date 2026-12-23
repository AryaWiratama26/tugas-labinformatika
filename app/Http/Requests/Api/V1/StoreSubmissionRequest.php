<?php

namespace App\Http\Requests\Api\V1;

use App\Services\SubmissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'subject_id' => 'required|exists:subjects,id',
            'module_id' => [
                'required',
                Rule::exists('modules', 'id')->where('subject_id', $this->input('subject_id')),
            ],
            'lab_class_id' => 'required|exists:lab_classes,id',
            'student_name' => 'required|string|max:255',
            'student_nim' => 'required|string|max:50',
            'assignment_file' => SubmissionService::FILE_RULES,
        ];
    }

    public function messages(): array
    {
        return [
            'assignment_file.max' => 'Ukuran file maksimal adalah 20MB.',
            'assignment_file.extensions' => 'Format file harus PDF, ZIP, atau DOCX.',
            'assignment_file.mimes' => 'Format file harus PDF, ZIP, atau DOCX.',
            'assignment_file.required' => 'File tugas wajib diunggah.',
            'module_id.exists' => 'Modul tidak termasuk dalam mata kuliah yang dipilih.',
        ];
    }
}
