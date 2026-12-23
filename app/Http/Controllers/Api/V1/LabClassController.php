<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ResolvesPerPage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LabClassRequest;
use App\Http\Resources\V1\LabClassResource;
use App\Models\LabClass;
use App\Services\DeletionService;

class LabClassController extends Controller
{
    use ResolvesPerPage;

    public function __construct(private DeletionService $deletion) {}

    public function index()
    {
        $query = LabClass::latest();
        if (request()->filled('search')) {
            $query->where('name', 'like', '%'.request('search').'%');
        }
        match (request()->input('visibility', 'visible')) {
            'hidden' => $query->hidden(),
            'all' => null,
            default => $query->visible(),
        };
        return LabClassResource::collection($query->paginate($this->perPage())->withQueryString());
    }

    public function store(LabClassRequest $request)
    {
        $class = LabClass::create($request->validated());
        return (new LabClassResource($class))->response()->setStatusCode(201);
    }

    public function show(LabClass $labClass)
    {
        return new LabClassResource($labClass);
    }

    public function update(LabClassRequest $request, LabClass $labClass)
    {
        $labClass->update($request->validated());
        return new LabClassResource($labClass);
    }

    public function destroy(LabClass $labClass)
    {
        $this->deletion->deleteLabClasses([$labClass->id]);
        return response()->json(['message' => 'Kelas dihapus.']);
    }
}
