<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Submission;
use App\Models\SubmissionMember;
use App\Models\Subject;
use App\Models\LabClass;
use App\Models\Module;
use App\Services\DeletionService;
use App\Services\GroupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmissionController extends Controller
{
    private const SORTS = [
        'latest' => 'Terbaru',
        'oldest' => 'Terlama',
        'name' => 'Nama A-Z',
        'nim' => 'NIM kecil-besar',
        'score_desc' => 'Nilai tertinggi',
        'score_asc' => 'Nilai terendah',
    ];

    private const PER_PAGES = [10, 20, 50];

    public function __construct(
        private DeletionService $deletion,
        private GroupService $groups,
    ) {}

    public function index(Request $request)
    {
        $query = Submission::with(['subject', 'module', 'labClass', 'members'])->withRevisionStatus();
        $this->applyFilters($query, $request);
        $this->applySort($query, $request->input('sort', 'latest'));

        $perPage = (int) $request->input('per_page', 20);
        if (! in_array($perPage, self::PER_PAGES, true)) {
            $perPage = 20;
        }

        $submissions = $query->paginate($perPage)->withQueryString();
        $subjects = Subject::orderBy('name')->get();
        $modules = Module::with('subject')->orderBy('name')->get();
        $classes = LabClass::orderBy('name')->get();
        $hiddenCount = Submission::hidden()->count();

        return view('admin.submissions.index', compact(
            'submissions', 'subjects', 'modules', 'classes', 'hiddenCount'
        ));
    }

    public function edit(Submission $submission)
    {
        $submission->load(['subject', 'module', 'labClass', 'members']);
        return view('admin.submissions.edit', compact('submission'));
    }

    public function update(Request $request, Submission $submission)
    {
        $request->validate([
            'score' => 'nullable|numeric|min:0|max:100',
            'feedback' => 'nullable|string|max:5000',
            'member_scores' => 'sometimes|array',
            'member_scores.*' => 'nullable|numeric|min:0|max:100',
        ]);

        $submission->forceFill([
            'score' => $request->score,
            'feedback' => $request->feedback,
            'is_hidden' => $request->boolean('is_hidden'),
        ]);

        DB::transaction(function () use ($request, $submission) {
            $memberScoresChanged = $this->groups->setMemberScores($submission, $request->input('member_scores', []));

            // Mengarsipkan saja tidak boleh mengubah jejak penilaian
            if ($memberScoresChanged || $submission->isDirty(['score', 'feedback'])) {
                $graded = $request->filled('score')
                    || $request->filled('feedback')
                    || $submission->members->contains(fn ($member) => $member->score !== null);
                $submission->forceFill([
                    'graded_at' => $graded ? now() : null,
                    'graded_by' => $graded ? (auth()->user()->name ?? 'admin') : null,
                ]);
            }

            $submission->save();
        });

        return redirect()->route('admin.submissions.index')
            ->with('success', "Nilai untuk {$submission->student_name} berhasil disimpan.");
    }

    public function updateMembers(Request $request, Submission $submission)
    {
        $data = $request->validateWithBag('members', array_merge(GroupService::inputRules(), [
            'group_name' => 'required|string|max:100',
            'student_name' => 'required|string|max:255',
            'student_nim' => 'required|string|max:50',
        ]));

        try {
            $this->groups->updateMembers($submission, $data);
        } catch (ValidationException $e) {
            throw $e->errorBag('members');
        }

        return redirect()->route('admin.submissions.edit', $submission)
            ->with('success', 'Data kelompok berhasil diperbarui.');
    }

    public function bulk(Request $request)
    {
        $request->validate([
            'action' => 'required|in:hide,unhide,delete,grade',
            'ids' => 'required|array|min:1',
            'ids.*' => 'exists:submissions,id',
            'score' => 'required_if:action,grade|nullable|numeric|min:0|max:100',
            'feedback' => 'nullable|string|max:5000',
        ]);

        $ids = $request->input('ids');
        $count = count($ids);

        match ($request->input('action')) {
            'hide' => Submission::whereIn('id', $ids)->update(['is_hidden' => true]),
            'unhide' => Submission::whereIn('id', $ids)->update(['is_hidden' => false]),
            // Feedback kosong berarti "jangan ubah", bukan "hapus feedback lama"
            'grade' => Submission::whereIn('id', $ids)->update([
                'score' => $request->input('score'),
                'graded_at' => now(),
                'graded_by' => auth()->user()->name ?? 'admin',
            ] + ($request->filled('feedback') ? ['feedback' => $request->input('feedback')] : [])),
            'delete' => $this->deletion->deleteSubmissions($ids),
        };

        $messages = [
            'hide' => "{$count} tugas disembunyikan dari daftar.",
            'unhide' => "{$count} tugas ditampilkan kembali.",
            'grade' => "Nilai {$count} tugas berhasil disimpan.",
            'delete' => "{$count} tugas dihapus permanen.",
        ];

        return redirect()->route('admin.submissions.index')
            ->with('success', $messages[$request->input('action')]);
    }

    public function export(Request $request)
    {
        $query = Submission::with(['subject', 'module', 'labClass', 'members'])->withRevisionStatus();

        if ($request->filled('ids')) {
            $ids = is_array($request->input('ids')) ? $request->input('ids') : explode(',', $request->input('ids'));
            $query->whereIn('id', $ids);
        } else {
            $this->applyFilters($query, $request);
        }
        $this->applySort($query, $request->input('sort', 'latest'));

        $submissions = $query->get();
        $filename = 'rekap_tugas_'.now()->format('Ymd_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($submissions) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($file, ['No', 'NIM', 'Nama Mahasiswa', 'Mata Kuliah', 'Modul', 'Kelas', 'Nilai', 'Feedback', 'Status', 'Nama File', 'Waktu Upload', 'Kelompok', 'Peran', 'Versi']);

            $no = 0;
            foreach ($this->csvRows($submissions) as [$sub, $member]) {
                fputcsv($file, [
                    ++$no,
                    $this->csvText($member->nim ?? $sub->student_nim),
                    $this->csvText($member->name ?? $sub->student_name),
                    $this->csvText($sub->subject?->name),
                    $this->csvText($sub->module?->name),
                    $this->csvText($sub->labClass?->name),
                    ($member ? $member->final_score : $sub->score) ?? '-',
                    $this->csvText($sub->feedback),
                    $sub->is_hidden ? 'Tersembunyi' : 'Ditampilkan',
                    $this->csvText($sub->file_name),
                    $sub->created_at->format('d/m/Y H:i'),
                    $this->csvText($sub->group_name),
                    $member ? ($member->is_leader ? 'Ketua' : 'Anggota') : '-',
                    $member ? ($sub->isLatestRevision() ? 'Terbaru' : 'Revisi lama') : '-',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function destroy(Submission $submission)
    {
        $this->deletion->deleteSubmissions([$submission->id]);

        return redirect()->route('admin.submissions.index')
            ->with('success', 'Data pengumpulan berhasil dihapus.');
    }

    private function applyFilters($query, Request $request): void
    {
        if ($request->filled('search')) {
            $query->search((string) $request->string('search'));
        }

        $query->ofType($request->input('type'));

        foreach (['subject_id', 'module_id', 'lab_class_id'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->input($filter));
            }
        }

        if ($request->input('graded') === '1') {
            $query->whereNotNull('score');
        } elseif ($request->input('graded') === '0') {
            $query->whereNull('score');
        }

        match ($request->input('visibility', 'visible')) {
            'hidden' => $query->hidden(),
            'all' => null,
            default => $query->visible(),
        };
    }

    private function applySort($query, string $sort): void
    {
        match ($sort) {
            'oldest' => $query->oldest(),
            'name' => $query->orderBy('student_name')->orderBy('id'),
            'nim' => $query->orderBy('student_nim')->orderBy('id'),
            'score_desc' => $query->orderByRaw('score IS NULL, score DESC')->orderBy('id'),
            'score_asc' => $query->orderByRaw('score IS NULL, score ASC')->orderBy('id'),
            default => $query->latest(),
        };
    }

    /**
     * Satu baris per mahasiswa: tugas kelompok dipecah per anggota.
     *
     * @return \Generator<int, array{0: Submission, 1: ?SubmissionMember}>
     */
    private function csvRows(iterable $submissions): \Generator
    {
        foreach ($submissions as $submission) {
            if ($submission->members->isEmpty()) {
                yield [$submission, null];
            }
            foreach ($submission->members as $member) {
                yield [$submission, $member];
            }
        }
    }

    /**
     * Cegah formula injection: nama dan NIM diisi publik, sedangkan Excel
     * menjalankan sel yang diawali karakter ini sebagai rumus.
     */
    private function csvText(?string $value): string
    {
        if (blank($value)) {
            return '-';
        }

        return preg_match('/^\s*[=+\-@]/', $value) ? "'".$value : $value;
    }

    public static function sorts(): array
    {
        return self::SORTS;
    }

    public static function perPages(): array
    {
        return self::PER_PAGES;
    }
}
