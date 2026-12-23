<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ResolvesPerPage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ModuleRequest;
use App\Http\Resources\V1\ModuleResource;
use App\Models\Module;
use App\Models\ModuleFile;
use App\Services\DeletionService;
use App\Services\ModuleFileService;

class ModuleController extends Controller
{
    use ResolvesPerPage;

    public function __construct(
        private ModuleFileService $moduleFiles,
        private DeletionService $deletion,
    ) {}

    public function index()
    {
        $query = Module::with(['subject', 'files'])->latest();

        if (request()->filled('subject_id')) {
            $query->where('subject_id', request('subject_id'));
        }
        if (request()->filled('search')) {
            $query->where('name', 'like', '%'.request('search').'%');
        }
        match (request()->input('visibility', 'visible')) {
            'hidden' => $query->hidden(),
            'all' => null,
            default => $query->visible(),
        };

        return ModuleResource::collection($query->paginate($this->perPage())->withQueryString());
    }

    public function store(ModuleRequest $request)
    {
        $module = $this->fillFromRequest(new Module, $request);
        $module->save();
        $this->moduleFiles->store($module, $request->file('files', []));
        $module->load(['subject', 'files']);

        return (new ModuleResource($module))->response()->setStatusCode(201);
    }

    public function show(Module $module)
    {
        $module->load(['subject', 'files']);

        return new ModuleResource($module);
    }

    public function update(ModuleRequest $request, Module $module)
    {
        $this->fillFromRequest($module, $request)->save();

        $this->moduleFiles->removeByIds($module, $request->input('remove_files', []));
        $this->moduleFiles->store($module, $request->file('files', []));

        $module->load(['subject', 'files']);

        return new ModuleResource($module);
    }

    private function fillFromRequest(Module $module, ModuleRequest $request): Module
    {
        return $module
            ->fill($request->safe()->except([
                'files', 'remove_files', 'submission_type', 'min_members', 'max_members',
            ]))
            ->fillSubmissionType($request->safe()->only(['submission_type', 'min_members', 'max_members']));
    }

    public function destroy(Module $module)
    {
        $this->deletion->deleteModules([$module->id]);

        return response()->json(['message' => 'Modul dihapus.']);
    }

    public function destroyFile(Module $module, ModuleFile $file)
    {
        abort_unless((int) $file->module_id === (int) $module->id, 404);

        $this->moduleFiles->delete($file);

        return response()->json(['message' => 'File modul dihapus.']);
    }
}
