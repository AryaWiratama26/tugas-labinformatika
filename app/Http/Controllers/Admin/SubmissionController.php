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
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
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

    /** Parameter daftar yang dibawa ke halaman nilai, supaya admin kembali ke posisi semula. */
    private const LIST_PARAMS = ['search', 'subject_id', 'module_id', 'lab_class_id', 'type', 'graded', 'visibility', 'sort', 'per_page', 'page'];

    public function __construct(
        private DeletionService $deletion,
        private GroupService $groups,
    ) {}

    public function index(Request $request)
    {
        $query = Submission::with(['subject', 'module', 'labClass', 'members'])->withRevisionStatus();
        $listParams = $this->listParams($request);
        $this->applyFilters($query, $listParams);
        $this->applySort($query, $listParams['sort'] ?? 'latest');

        $perPage = (int) $request->input('per_page', 20);
        if (! in_array($perPage, self::PER_PAGES, true)) {
            $perPage = 20;
        }

        $submissions = $query->paginate($perPage)->withQueryString();
        if ($submissions->isEmpty() && $submissions->currentPage() > 1) {
            // Halaman terakhir bisa kosong setelah isinya dihapus atau diarsipkan
            return redirect($submissions->url($submissions->lastPage()));
        }
        $subjects = Subject::orderBy('name')->get();
        $modules = Module::with('subject')->orderBy('name')->get();
        $classes = LabClass::orderBy('name')->get();
        $tabs = $this->tabs($listParams);

        return view('admin.submissions.index', compact(
            'submissions', 'subjects', 'modules', 'classes', 'tabs', 'listParams'
        ));
    }

    /**
     * Pintu masuk antrean: langsung buka tugas pertama yang belum dinilai.
     */
    public function next(Request $request)
    {
        $params = $this->listParams($request);
        $first = $this->queue($params)->first();

        return $first
            ? redirect()->route('admin.submissions.edit', [$first] + $params)
            : redirect()->route('admin.submissions.index', $params)->with('success', 'Semua tugas di sini sudah dinilai.');
    }

    public function edit(Request $request, Submission $submission)
    {
        $submission->load(['subject', 'module', 'labClass', 'members']);
        $listParams = $this->listParams($request);
        $queue = $this->queue($listParams, $submission);
        $nextId = $this->nextInQueue($queue, $submission);
        $remaining = $queue->reject(fn ($id) => $id === $submission->id)->count();

        return view('admin.submissions.edit', compact('submission', 'listParams', 'nextId', 'remaining'));
    }

    public function update(Request $request, Submission $submission)
    {
        $request->validate([
            'score' => ($request->boolean('next') ? 'required' : 'nullable').'|numeric|min:0|max:100',
            'feedback' => 'nullable|string|max:5000',
            'member_scores' => 'sometimes|array',
            'member_scores.*' => 'nullable|numeric|min:0|max:100',
        ], ['score.required' => 'Isi nilainya dulu, atau pilih "Lewati" untuk menilai nanti.']);

        $listParams = $this->listParams($request);
        // Dihitung sebelum disimpan, selagi tugas ini masih punya posisi di antrean
        $nextId = $this->nextInQueue($this->queue($listParams, $submission), $submission);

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

        $name = $submission->isGroup() ? $submission->group_name : $submission->student_name;
        $message = "Nilai untuk {$name} berhasil disimpan.";

        if ($request->boolean('next') && $nextId) {
            return redirect()->route('admin.submissions.edit', [$nextId] + $listParams)->with('success', $message);
        }

        return redirect()->route('admin.submissions.index', $listParams)
            ->with('success', $request->boolean('next') ? $message.' Tidak ada lagi yang perlu dinilai di sini.' : $message);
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

        return redirect()->route('admin.submissions.edit', [$submission] + $this->listParams($request))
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
            'hide' => "{$count} tugas dipindahkan ke Arsip.",
            'unhide' => "{$count} tugas dikembalikan dari Arsip.",
            'grade' => "Nilai {$count} tugas berhasil disimpan.",
            'delete' => "{$count} tugas dihapus permanen.",
        ];

        $response = redirect()->back(fallback: route('admin.submissions.index'))
            ->with('success', $messages[$request->input('action')]);

        // Arsip tidak merusak apa pun, jadi cukup tombol "Urungkan" tanpa dialog konfirmasi
        return $request->input('action') === 'hide'
            ? $response->with('undo', ['url' => route('admin.submissions.bulk'), 'action' => 'unhide', 'ids' => $ids])
            : $response;
    }

    public function export(Request $request)
    {
        $query = Submission::with(['subject', 'module', 'labClass', 'members'])->withRevisionStatus();

        if ($request->filled('ids')) {
            $ids = is_array($request->input('ids')) ? $request->input('ids') : explode(',', $request->input('ids'));
            $query->whereIn('id', $ids);
        } else {
            $this->applyFilters($query, $this->listParams($request));
        }
        $this->applySort($query, $this->listParams($request)['sort'] ?? 'latest');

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

        return redirect()->back(fallback: route('admin.submissions.index'))
            ->with('success', "Tugas {$submission->student_name} sudah dihapus.");
    }

    /**
     * @return array<string, string>
     */
    private function listParams(Request $request): array
    {
        return array_filter(
            $request->only(self::LIST_PARAMS),
            fn ($value) => is_scalar($value) && (string) $value !== '',
        );
    }

    /**
     * ID tugas yang belum dinilai, urut seperti di daftar. $current selalu ikut kalau
     * masih cocok dengan filternya, supaya "berikutnya" dihitung dari posisinya.
     */
    private function queue(array $params, ?Submission $current = null): Collection
    {
        $query = Submission::query();
        $this->applyFilters($query, Arr::except($params, 'graded'));
        $query->where(function ($q) use ($current) {
            $q->where(fn ($ungraded) => $ungraded->ungraded());
            if ($current) {
                $q->orWhere('submissions.id', $current->id);
            }
        });
        $this->applySort($query, $params['sort'] ?? 'latest');

        return $query->pluck('id');
    }

    private function nextInQueue(Collection $queue, Submission $current): ?int
    {
        $position = $queue->search($current->id);
        $others = $position === false
            ? $queue
            : $queue->slice($position + 1)->concat($queue->take($position));

        return $others->first();
    }

    /**
     * @return array<int, array{label: string, params: array<string, string>, count: int, active: bool}>
     */
    private function tabs(array $params): array
    {
        $base = Arr::except($params, ['graded', 'visibility', 'page']);
        $definitions = [
            ['Semua', []],
            ['Belum dinilai', ['graded' => '0']],
            ['Sudah dinilai', ['graded' => '1']],
            ['Arsip', ['visibility' => 'hidden']],
        ];
        $current = Arr::only($params, ['graded', 'visibility']);
        if (($current['visibility'] ?? null) === 'visible') {
            unset($current['visibility']);
        }

        return array_map(function ($definition) use ($base, $current) {
            [$label, $state] = $definition;
            $query = Submission::query();
            $this->applyFilters($query, $base + $state);

            return ['label' => $label, 'params' => $base + $state, 'count' => $query->count(), 'active' => $current == $state];
        }, $definitions);
    }

    private function applyFilters($query, array $params): void
    {
        if (isset($params['search'])) {
            $query->search((string) $params['search']);
        }

        $query->ofType($params['type'] ?? null);

        foreach (['subject_id', 'module_id', 'lab_class_id'] as $filter) {
            if (isset($params[$filter])) {
                $query->where($filter, $params[$filter]);
            }
        }

        match ((string) ($params['graded'] ?? '')) {
            '1' => $query->whereNotNull('score'),
            '0' => $query->ungraded(),
            default => null,
        };

        match ($params['visibility'] ?? 'visible') {
            'hidden' => $query->hidden(),
            'all' => null,
            default => $query->visible(),
        };
    }

    private function applySort($query, string $sort): void
    {
        match ($sort) {
            'oldest' => $query->oldest()->orderBy('id'),
            'name' => $query->orderBy('student_name')->orderBy('id'),
            'nim' => $query->orderBy('student_nim')->orderBy('id'),
            'score_desc' => $query->orderByRaw('score IS NULL, score DESC')->orderBy('id'),
            'score_asc' => $query->orderByRaw('score IS NULL, score ASC')->orderBy('id'),
            default => $query->latest()->orderByDesc('id'),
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
