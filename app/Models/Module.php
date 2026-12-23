<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Module extends Model
{
    protected $fillable = ['subject_id', 'name', 'description', 'deadline', 'image_path', 'is_hidden'];

    protected $appends = ['is_expired'];

    protected $casts = [
        'deadline' => 'datetime',
        'is_hidden' => 'boolean',
    ];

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
