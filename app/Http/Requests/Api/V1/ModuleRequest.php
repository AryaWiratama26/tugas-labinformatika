<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Module;
use App\Services\ModuleFileService;
use Illuminate\Foundation\Http\FormRequest;

class ModuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return array_merge([
            'subject_id' => $required.'|exists:subjects,id',
            'name' => $required.'|string|max:255',
            'description' => 'nullable|string',
            'deadline' => 'nullable|date',
            'is_hidden' => 'sometimes|boolean',
        ], Module::submissionTypeRules(), ModuleFileService::rules());
    }
}
