<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ResolvesPerPage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SubjectRequest;
use App\Http\Resources\V1\ModuleResource;
use App\Http\Resources\V1\SubjectResource;
use App\Models\Subject;
use App\Services\DeletionService;

class SubjectController extends Controller
{
    use ResolvesPerPage;

    public function __construct(private DeletionService $deletion) {}

    public function index()
    {
        $query = Subject::withCount(['modules', 'submissions'])->latest();
        match (request()->input('visibility', 'visible')) {
            'hidden' => $query->hidden(),
            'all' => null,
            default => $query->visible(),
        };
        return SubjectResource::collection($query->paginate($this->perPage())->withQueryString());
    }

    public function store(SubjectRequest $request)
    {
        $subject = Subject::create($request->validated());
        return (new SubjectResource($subject))->response()->setStatusCode(201);
    }

    public function show(Subject $subject)
    {
        $subject->loadCount(['modules', 'submissions']);
        return new SubjectResource($subject);
    }

    public function update(SubjectRequest $request, Subject $subject)
    {
        $subject->update($request->validated());
        return new SubjectResource($subject);
    }

    public function destroy(Subject $subject)
    {
        $this->deletion->deleteSubjects([$subject->id]);
        return response()->json(['message' => 'Mata kuliah dihapus.']);
    }

    public function modules(Subject $subject)
    {
        $query = $subject->modules()->with(['subject', 'files'])->latest();
        match (request()->input('visibility', 'visible')) {
            'hidden' => $query->hidden(),
            'all' => null,
            default => $query->visible(),
        };
        return ModuleResource::collection($query->paginate($this->perPage())->withQueryString());
    }
}
