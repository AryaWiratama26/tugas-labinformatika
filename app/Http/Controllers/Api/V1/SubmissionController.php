<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\SubmissionRejectedException;
use App\Http\Controllers\Api\V1\Concerns\ResolvesPerPage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreSubmissionRequest;
use App\Http\Requests\Api\V1\UpdateGradeRequest;
use App\Http\Requests\Api\V1\UpdateMembersRequest;
use App\Http\Resources\V1\SubmissionResource;
use App\Models\Submission;
use App\Services\DeletionService;
use App\Services\GroupService;
use App\Services\SubmissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class SubmissionController extends Controller
{
    use ResolvesPerPage;

    private const RELATIONS = ['subject', 'module', 'labClass', 'members'];

    public function __construct(
        private SubmissionService $submissions,
        private DeletionService $deletion,
        private GroupService $groups,
    ) {}

    public function index(Request $request)
    {
        $query = Submission::with(self::RELATIONS)->withRevisionStatus()->latest();

        if ($request->filled('search')) {
            $query->search((string) $request->string('search'));
        }
        if ($request->filled('nim')) {
            $query->forNim((string) $request->string('nim'));
        }
        $query->ofType($request->input('type'));
        foreach (['subject_id', 'module_id', 'lab_class_id'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->input($filter));
            }
        }
        if ($request->filled('graded')) {
            $request->boolean('graded')
                ? $query->whereNotNull('score')
                : $query->whereNull('score');
        }

        match ($request->input('visibility', 'visible')) {
            'hidden' => $query->hidden(),
            'all' => null,
            default => $query->visible(),
        };

        return SubmissionResource::collection($query->paginate($this->perPage())->withQueryString());
    }

    public function store(StoreSubmissionRequest $request)
    {
        try {
            $submission = $this->submissions->create(
                $request->safe()->except('assignment_file'),
                $request->file('assignment_file')
            );
        } catch (ValidationException $e) {
            throw $e;
        } catch (SubmissionRejectedException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('API submission upload failed', ['exception' => $e]);

            return response()->json(['message' => 'Gagal mengunggah berkas. Silakan coba lagi.'], 500);
        }

        $submission->load(self::RELATIONS);

        return (new SubmissionResource($submission))->response()->setStatusCode(201);
    }

    public function show(Submission $submission)
    {
        $submission->load(self::RELATIONS);

        return new SubmissionResource($submission);
    }

    public function update(UpdateGradeRequest $request, Submission $submission)
    {
        $data = $request->validated();
        $payload = [];

        foreach (['score', 'feedback', 'is_hidden'] as $field) {
            if (array_key_exists($field, $data)) {
                $payload[$field] = $data[$field];
            }
        }

        $memberScores = array_key_exists('members', $data)
            ? $this->groups->scoresByMemberId($submission, $data['members'])
            : [];

        if (array_key_exists('score', $data) || array_key_exists('feedback', $data) || $memberScores !== []) {
            $payload['graded_at'] = now();
            $payload['graded_by'] = $request->attributes->get('api_key')?->name ?? $submission->graded_by;
        }

        DB::transaction(function () use ($submission, $payload, $memberScores) {
            $submission->forceFill($payload)->save();
            $this->groups->setMemberScores($submission, $memberScores);
        });

        $submission->load(self::RELATIONS);

        return new SubmissionResource($submission);
    }

    public function updateMembers(UpdateMembersRequest $request, Submission $submission)
    {
        $this->groups->updateMembers($submission, $request->validated());

        return new SubmissionResource($submission->load(self::RELATIONS));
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

        match ($request->input('action')) {
            'hide' => Submission::whereIn('id', $ids)->update(['is_hidden' => true]),
            'unhide' => Submission::whereIn('id', $ids)->update(['is_hidden' => false]),
            'grade' => Submission::whereIn('id', $ids)->update([
                'score' => $request->input('score'),
                'graded_at' => now(),
                'graded_by' => $request->attributes->get('api_key')?->name,
            ] + ($request->filled('feedback') ? ['feedback' => $request->input('feedback')] : [])),
            'delete' => $this->deletion->deleteSubmissions($ids),
        };

        return response()->json([
            'message' => 'Aksi bulk selesai.',
            'action' => $request->input('action'),
            'affected' => count($ids),
        ]);
    }

    public function destroy(Submission $submission)
    {
        $this->deletion->deleteSubmissions([$submission->id]);

        return response()->json(['message' => 'Submission dihapus.']);
    }
}
