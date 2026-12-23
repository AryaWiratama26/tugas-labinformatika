<?php

namespace App\Models;

use App\Services\GroupService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class Module extends Model
{
    public const TYPE_INDIVIDUAL = 'individual';

    public const TYPE_GROUP = 'group';

    protected $fillable = [
        'subject_id', 'name', 'description', 'deadline', 'image_path', 'is_hidden',
        'submission_type', 'min_members', 'max_members',
    ];

    protected $attributes = ['submission_type' => self::TYPE_INDIVIDUAL];

    protected $appends = ['is_expired'];

    protected $casts = [
        'deadline' => 'datetime',
        'is_hidden' => 'boolean',
        'min_members' => 'integer',
        'max_members' => 'integer',
    ];

    public function isGroup(): bool
    {
        return $this->submission_type === self::TYPE_GROUP;
    }

    public static function submissionTypeRules(): array
    {
        $size = 'nullable|integer|min:2|max:'.GroupService::MAX_SIZE;

        return [
            'submission_type' => 'sometimes|required|in:'.self::TYPE_INDIVIDUAL.','.self::TYPE_GROUP,
            'min_members' => $size,
            'max_members' => $size,
        ];
    }

    /**
     * Terapkan jenis pengumpulan. Isian yang tidak dikirim memakai nilai modul saat ini.
     *
     * @throws ValidationException
     */
    public function fillSubmissionType(array $data): static
    {
        $type = $data['submission_type'] ?? $this->submission_type;

        if ($this->exists && $type !== $this->submission_type && $this->submissions()->exists()) {
            throw ValidationException::withMessages(['submission_type' => __('submission.type_locked')]);
        }

        $isGroup = $type === self::TYPE_GROUP;
        $min = $isGroup ? (int) ($data['min_members'] ?? $this->min_members ?? 2) : null;
        $max = $isGroup ? (int) ($data['max_members'] ?? $this->max_members ?? max(5, $min)) : null;

        if ($isGroup && $min > $max) {
            throw ValidationException::withMessages(['max_members' => __('submission.group_size_range')]);
        }

        return $this->fill(['submission_type' => $type, 'min_members' => $min, 'max_members' => $max]);
    }

    public function scopeVisible($query)
    {
        return $query->where('is_hidden', false);
    }

    public function scopeHidden($query)
    {
        return $query->where('is_hidden', true);
    }

    /**
     * Input tanpa zona waktu dianggap waktu aplikasi (WIB). Input ber-offset, misalnya
     * "2026-12-23T16:59:00Z" dari API, dikonversi dulu supaya tidak tersimpan mentah.
     */
    public function setDeadlineAttribute($value): void
    {
        $this->attributes['deadline'] = blank($value)
            ? null
            : Carbon::parse($value)->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->deadline !== null && now()->isAfter($this->deadline);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function submissions()
    {
        return $this->hasMany(Submission::class);
    }

    public function files()
    {
        return $this->hasMany(ModuleFile::class);
    }
}
