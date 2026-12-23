<?php

namespace App\Http\Requests\Api\V1;

use App\Services\GroupService;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMembersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return array_merge(GroupService::inputRules(), [
            'student_name' => 'sometimes|required|string|max:255',
            'student_nim' => 'sometimes|required|string|max:50',
            // Wajib dikirim (boleh kosong) supaya anggota tidak terhapus karena lupa menyertakannya
            'members' => 'present|array|max:'.(GroupService::MAX_SIZE - 1),
        ]);
    }
}
