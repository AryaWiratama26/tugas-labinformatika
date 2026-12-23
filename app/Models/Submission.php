<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Submission extends Model
{
    protected $fillable = [
        'subject_id',
        'module_id',
        'lab_class_id',
        'student_name',
        'student_nim',
        'group_key',
        'group_name',
        'file_name',
        'file_path',
        'google_drive_id',
        'file_size',
        'score',
        'feedback',
        'is_hidden',
        'graded_at',
        'graded_by',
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
     * Untuk tugas kelompok, hanya kiriman terakhir yang berlaku. Tugas individu selalu lolos.
     */
    public function scopeLatestRevision($query)
    {
        return $query->whereNotExists(fn ($newer) => self::newerRevisions($newer->selectRaw('1')));
    }

    /**
     * Antrean penilaian: belum bernilai dan bukan revisi lama yang sudah digantikan.
     */
    public function scopeUngraded($query)
    {
        return $query->whereNull('score')->latestRevision();
    }

    public function scopeWithRevisionStatus($query)
    {
        return $query->addSelect([
            'newer_revisions_count' => self::newerRevisions(DB::query()->selectRaw('count(*)')),
        ]);
    }

    private static function newerRevisions($query)
    {
        return $query->from('submissions as newer')
            ->whereColumn('newer.group_key', 'submissions.group_key')
            ->whereColumn('newer.id', '>', 'submissions.id');
    }

    /**
     * Cocokkan nama atau NIM pengumpul, anggota kelompok, dan nama kelompok.
     */
    public function scopeSearch($query, string $term)
    {
        $like = '%'.$term.'%';

        return $query->where(function ($q) use ($like) {
            $q->where('student_name', 'like', $like)
                ->orWhere('student_nim', 'like', $like)
                ->orWhere('group_name', 'like', $like)
                ->orWhereHas('members', fn ($m) => $m->where('name', 'like', $like)->orWhere('nim', 'like', $like));
        });
    }

    public function scopeForNim($query, string $nim)
    {
        return $query->where(function ($q) use ($nim) {
            $q->where('student_nim', $nim)
                ->orWhereHas('members', fn ($m) => $m->where('nim', SubmissionMember::normalizeNim($nim)));
        });
    }

    public function scopeOfType($query, ?string $type)
    {
        return match ($type) {
            Module::TYPE_GROUP => $query->whereNotNull('group_key'),
            Module::TYPE_INDIVIDUAL => $query->whereNull('group_key'),
            default => $query,
        };
    }

    public function isGroup(): bool
    {
        return $this->group_key !== null;
    }

    public function isLatestRevision(): bool
    {
        if (! $this->isGroup()) {
            return true;
        }

        $newer = $this->attributes['newer_revisions_count']
            ?? self::where('group_key', $this->group_key)->where('id', '>', $this->id)->count();

        return (int) $newer === 0;
    }

    /**
     * Semua orang di kelompok termasuk ketua. Kosong untuk tugas individu.
     */
    public function members()
    {
        return $this->hasMany(SubmissionMember::class)
            ->orderByDesc('is_leader')
            ->orderBy('id')
            ->chaperone('submission');
    }

    protected $casts = [
        'score' => 'decimal:2',
        'graded_at' => 'datetime',
        'is_hidden' => 'boolean',
    ];

    /**
     * ID file Drive. Kolom google_drive_id menyimpan URL, bukan ID.
     */
    public function getDriveFileIdAttribute(): ?string
    {
        $url = (string) $this->google_drive_id;

        if (preg_match('~/d/([\w-]+)~', $url, $match) || preg_match('~[?&]id=([\w-]+)~', $url, $match)) {
            return $match[1];
        }

        return null;
    }

    public function getPreviewUrlAttribute(): ?string
    {
        if ($this->drive_file_id) {
            return "https://drive.google.com/file/d/{$this->drive_file_id}/preview";
        }

        return preg_match('~^https?://~', (string) $this->google_drive_id) ? $this->google_drive_id : null;
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function module()
    {
        return $this->belongsTo(Module::class);
    }

    public function labClass()
    {
        return $this->belongsTo(LabClass::class);
    }
}
