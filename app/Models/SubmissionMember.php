<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SubmissionMember extends Model
{
    protected $fillable = ['submission_id', 'name', 'nim', 'is_leader', 'score'];

    protected $casts = [
        'is_leader' => 'boolean',
        'score' => 'decimal:2',
    ];

    /**
     * Samakan bentuk NIM supaya "3120 10001" dan "312010001" terbaca sebagai orang yang sama.
     */
    public static function normalizeNim(string $nim): string
    {
        return Str::upper(preg_replace('/\s+/u', '', $nim));
    }

    public function submission()
    {
        return $this->belongsTo(Submission::class);
    }

    public function getFinalScoreAttribute(): ?string
    {
        return $this->score ?? $this->submission->score;
    }
}
