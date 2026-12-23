<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LabClass;
use App\Services\DeletionService;
use Illuminate\Http\Request;

class LabClassController extends Controller
{
    public function __construct(private DeletionService $deletion) {}

    public function index(Request $request)
    {
        $query = LabClass::withCount('submissions')->latest();
        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->search.'%');
        }
        match ($request->input('visibility', 'visible')) {
            'hidden' => $query->hidden(),
            'all' => null,
            default => $query->visible(),
        };
        $classes = $query->get();
        $activeCount = LabClass::visible()->count();
        $hiddenCount = LabClass::hidden()->count();

        return view('admin.classes.index', compact('classes', 'activeCount', 'hiddenCount'));
    }

    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'action' => 'sometimes|in:delete,hide,unhide',
            'ids' => 'required|array|min:1',
            'ids.*' => 'exists:lab_classes,id',
        ]);

        $action = $request->input('action', 'delete');
        $ids = $request->input('ids');
        $count = count($ids);

        match ($action) {
            'hide' => LabClass::whereIn('id', $ids)->update(['is_hidden' => true]),
            'unhide' => LabClass::whereIn('id', $ids)->update(['is_hidden' => false]),
            default => $this->deletion->deleteLabClasses($ids),
        };

        $messages = [
            'hide' => "{$count} kelas diarsipkan, tidak tampil di form mahasiswa.",
            'unhide' => "{$count} kelas ditampilkan kembali.",
            'delete' => "{$count} kelas beserta tugasnya dihapus.",
        ];

        return redirect()->back(fallback: route('admin.classes.index'))->with('success', $messages[$action]);
    }

    public function create()
    {
        return view('admin.classes.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        LabClass::create($data);

        return redirect()->route('admin.classes.index')->with('success', 'Kelas berhasil ditambahkan.');
    }

    public function edit(LabClass $labClass)
    {
        return view('admin.classes.edit', compact('labClass'));
    }

    public function update(Request $request, LabClass $labClass)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $labClass->update($data);

        return redirect()->route('admin.classes.index')->with('success', 'Kelas berhasil diperbarui.');
    }

    public function destroy(LabClass $labClass)
    {
        $this->deletion->deleteLabClasses([$labClass->id]);

        return redirect()->route('admin.classes.index')->with('success', 'Kelas berhasil dihapus.');
    }
}
