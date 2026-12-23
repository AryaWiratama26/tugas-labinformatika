<?php

namespace App\Services;

use App\Models\Module;
use App\Models\Submission;
use App\Models\SubmissionMember;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Aturan tugas kelompok, dipakai bersama oleh form publik, panel admin, dan API.
 */
class GroupService
{
    /** Batas teknis per kelompok, termasuk ketua. Batas sebenarnya diatur per modul. */
    public const MAX_SIZE = 20;

    /** "members" berisi anggota selain ketua. Ketua memakai student_name dan student_nim. */
    public static function inputRules(): array
    {
        return [
            'group_name' => 'nullable|string|max:100',
            'members' => 'nullable|array|max:'.(self::MAX_SIZE - 1),
            'members.*' => 'array',
            'members.*.name' => 'required|string|max:255',
            'members.*.nim' => 'required|string|max:50',
        ];
    }

    /**
     * Periksa isian kelompok untuk pengumpulan baru.
     *
     * @return array{key: string, name: string, members: array<int, array{name: string, nim: string, is_leader: bool}>}|null
     *
     * @throws ValidationException
     */
    public function resolve(Module $module, array $data): ?array
    {
        $members = $data['members'] ?? [];

        if (! $module->isGroup()) {
            if ($members !== [] || filled($data['group_name'] ?? null)) {
                throw ValidationException::withMessages(['members' => __('submission.group_not_allowed')]);
            }

            return null;
        }

        $errors = [];

        if (blank($data['group_name'] ?? null)) {
            $errors['group_name'] = __('submission.group_name_required');
        }

        $size = count($members) + 1;
        if ($size < $module->min_members || $size > $module->max_members) {
            $errors['members'] = __('submission.group_size', [
                'min' => $module->min_members, 'max' => $module->max_members, 'count' => $size,
            ]);
        }

        $roster = $this->roster($data['student_name'], $data['student_nim'], $members);
        $key = $this->existingKey($module, $roster['student_nim']['nim']);
        $errors += $this->nimErrors($module->id, $roster, $key);

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return [
            'key' => $key ?? (string) Str::uuid(),
            'name' => $data['group_name'],
            'members' => array_values($roster),
        ];
    }

    /**
     * Ganti daftar anggota. Batas min/maks modul sengaja tidak dipakai di sini, supaya
     * admin bisa mengeluarkan NIM yang keliru tanpa harus langsung mencari penggantinya.
     *
     * @throws ValidationException
     */
    public function updateMembers(Submission $submission, array $data): void
    {
        $this->ensureGroup($submission);

        DB::transaction(function () use ($submission, $data) {
            Module::whereKey($submission->module_id)->lockForUpdate()->first();

            $roster = $this->roster(
                $data['student_name'] ?? $submission->student_name,
                $data['student_nim'] ?? $submission->student_nim,
                $data['members'] ?? [],
            );

            if ($errors = $this->nimErrors($submission->module_id, $roster, $submission->group_key)) {
                throw ValidationException::withMessages($errors);
            }

            $submission->update([
                'student_name' => $roster['student_nim']['name'],
                'student_nim' => $roster['student_nim']['nim'],
                'group_name' => $data['group_name'] ?? $submission->group_name,
            ]);

            // Baris dengan NIM yang sama diperbarui, bukan dibuat ulang, supaya nilai khususnya bertahan
            $submission->members()->whereNotIn('nim', array_column($roster, 'nim'))->delete();
            foreach ($roster as $member) {
                $submission->members()->updateOrCreate(
                    ['nim' => $member['nim']],
                    ['name' => $member['name'], 'is_leader' => $member['is_leader']],
                );
            }
        });

        $submission->unsetRelation('members');
    }

    /**
     * Atur nilai khusus. Anggota yang tidak disebut tidak berubah, null berarti ikut nilai kelompok.
     *
     * @param  array<int, int|float|string|null>  $scores  nilai per ID anggota
     * @return bool ada nilai yang berubah
     */
    public function setMemberScores(Submission $submission, array $scores): bool
    {
        $changed = false;

        foreach ($submission->members as $member) {
            if (! array_key_exists($member->id, $scores)) {
                continue;
            }

            $member->score = $scores[$member->id];
            if ($member->isDirty('score')) {
                $member->save();
                $changed = true;
            }
        }

        return $changed;
    }

    /**
     * Ubah daftar nilai per NIM (format API) menjadi nilai per ID anggota.
     *
     * @param  array<int, array{nim: string, score: int|float|string|null}>  $items
     * @return array<int, int|float|string|null>
     *
     * @throws ValidationException
     */
    public function scoresByMemberId(Submission $submission, array $items): array
    {
        $this->ensureGroup($submission);

        $ids = $submission->members->pluck('id', 'nim');
        $scores = [];
        $errors = [];

        foreach ($items as $index => $item) {
            $nim = SubmissionMember::normalizeNim($item['nim']);

            if ($ids->has($nim)) {
                $scores[$ids[$nim]] = $item['score'];
            } else {
                $errors["members.{$index}.nim"] = __('submission.group_nim_unknown', ['nim' => $nim]);
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $scores;
    }

    private function ensureGroup(Submission $submission): void
    {
        if (! $submission->isGroup()) {
            throw ValidationException::withMessages(['members' => __('submission.group_not_allowed')]);
        }
    }

    /**
     * Satukan ketua dan anggota. Kuncinya nama field, supaya pesan error menunjuk isian yang tepat.
     *
     * @return array<string, array{name: string, nim: string, is_leader: bool}>
     */
    private function roster(string $leaderName, string $leaderNim, array $members): array
    {
        $roster = ['student_nim' => [
            'name' => $leaderName,
            'nim' => SubmissionMember::normalizeNim($leaderNim),
            'is_leader' => true,
        ]];

        foreach ($members as $index => $member) {
            $roster["members.{$index}.nim"] = [
                'name' => $member['name'],
                'nim' => SubmissionMember::normalizeNim($member['nim']),
                'is_leader' => false,
            ];
        }

        return $roster;
    }

    /**
     * Kelompok yang kiriman terbarunya diketuai NIM ini. Kiriman berikutnya dihitung sebagai revisi.
     */
    private function existingKey(Module $module, string $leaderNim): ?string
    {
        return Submission::latestRevision()
            ->whereNotNull('group_key')
            ->where('module_id', $module->id)
            ->where('student_nim', $leaderNim)
            ->value('group_key');
    }

    /**
     * @param  array<string, array{name: string, nim: string, is_leader: bool}>  $roster
     * @return array<string, string>
     */
    private function nimErrors(int $moduleId, array $roster, ?string $ownKey): array
    {
        $taken = SubmissionMember::whereIn('nim', array_column($roster, 'nim'))
            ->whereHas('submission', function ($query) use ($moduleId, $ownKey) {
                $query->latestRevision()->where('module_id', $moduleId);
                if ($ownKey !== null) {
                    $query->where('group_key', '!=', $ownKey);
                }
            })
            ->pluck('nim')
            ->all();

        $errors = [];
        $seen = [];

        foreach ($roster as $field => $member) {
            if (in_array($member['nim'], $seen, true)) {
                $errors[$field] = __('submission.group_nim_duplicate', ['nim' => $member['nim']]);
            } elseif (in_array($member['nim'], $taken, true)) {
                $errors[$field] = __('submission.group_nim_taken', ['nim' => $member['nim']]);
            }
            $seen[] = $member['nim'];
        }

        return $errors;
    }
}
