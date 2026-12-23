<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ModuleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'subject_id' => $this->subject_id,
            'name' => $this->name,
            'description' => $this->description,
            'deadline' => $this->deadline?->toIso8601String(),
            'is_expired' => (bool) $this->is_expired,
            'submission_type' => $this->submission_type,
            'min_members' => $this->min_members,
            'max_members' => $this->max_members,
            'is_hidden' => (bool) $this->is_hidden,
            'image_url' => $this->image_path ? asset('storage/'.$this->image_path) : null,
            'files' => $this->whenLoaded('files', fn () => $this->files->map(fn ($file) => [
                'id' => $file->id,
                'name' => $file->original_name,
                'url' => $file->url,
                'extension' => $file->extension,
                'size' => $file->human_size,
                'bytes' => $file->file_size,
            ])),
            'subject' => new SubjectResource($this->whenLoaded('subject')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
