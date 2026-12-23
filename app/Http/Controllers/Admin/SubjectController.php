<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use App\Services\DeletionService;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    public function __construct(private DeletionService $deletion) {}

    public function index(Request $request)
    {
        $query = Subject::withCount(['modules', 'submissions'])->latest();
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%'.$request->search.'%')
                    ->orWhere('code', 'like', '%'.$request->search.'%');
            });
        }
        match ($request->input('visibility', 'visible')) {
            'hidden' => $query->hidden(),
            'all' => null,
            default => $query->visible(),
        };
        $subjects = $query->get();
        $activeCount = Subject::visible()->count();
        $hiddenCount = Subject::hidden()->count();

        return view('admin.subjects.index', compact('subjects', 'activeCount', 'hiddenCount'));
    }

    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'action' => 'sometimes|in:delete,hide,unhide',
            'ids' => 'required|array|min:1',
            'ids.*' => 'exists:subjects,id',
        ]);

        $action = $request->input('action', 'delete');
        $ids = $request->input('ids');
        $count = count($ids);

        if ($action === 'delete') {
            $this->deletion->deleteSubjects($ids);
        } else {
            Subject::whereIn('id', $ids)->update(['is_hidden' => $action === 'hide']);
        }

        $messages = [
            'hide' => "{$count} mata kuliah diarsipkan, tidak tampil di form mahasiswa.",
            'unhide' => "{$count} mata kuliah ditampilkan kembali.",
            'delete' => "{$count} mata kuliah beserta modul dan tugasnya dihapus.",
        ];

        return redirect()->back(fallback: route('admin.subjects.index'))->with('success', $messages[$action]);
    }

    public function create()
    {
        return view('admin.subjects.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
        ]);

        $subject = Subject::create($data);

        return redirect()->route('admin.subjects.index')
            ->with('success', "Mata kuliah {$subject->name} berhasil ditambahkan.")
            ->with('next', ['label' => 'Tambah modulnya', 'url' => route('admin.modules.create', ['subject_id' => $subject->id])]);
    }

    public function edit(Subject $subject)
    {
        return view('admin.subjects.edit', compact('subject'));
    }

    public function update(Request $request, Subject $subject)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
        ]);

        $subject->update($data);

        return redirect()->route('admin.subjects.index')->with('success', 'Mata kuliah berhasil diperbarui.');
    }

    public function destroy(Subject $subject)
    {
        $this->deletion->deleteSubjects([$subject->id]);

        return redirect()->route('admin.subjects.index')->with('success', 'Mata kuliah berhasil dihapus.');
    }
}
