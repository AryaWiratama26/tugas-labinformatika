<?php

namespace App\Http\Controllers;

use App\Exceptions\SubmissionRejectedException;
use App\Models\LabClass;
use App\Models\Subject;
use App\Services\SubmissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SubmissionController extends Controller
{
    public function __construct(private SubmissionService $submissions) {}

    public function create()
    {
        $subjects = Subject::visible()->orderBy('name')->get();
        $classes = LabClass::visible()->orderBy('name')->get();

        return view('welcome', compact('subjects', 'classes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'module_id' => 'required|exists:modules,id',
            'lab_class_id' => 'required|exists:lab_classes,id',
            'student_name' => 'required|string|max:255',
            'student_nim' => 'required|string|max:50',
            'assignment_file' => 'required|file|max:20480',
        ], [
            'assignment_file.max' => 'Ukuran file maksimal adalah 20MB.',
            'assignment_file.required' => 'File tugas wajib diunggah.',
        ]);

        try {
            $this->submissions->create($validated, $request->file('assignment_file'));
        } catch (SubmissionRejectedException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Submission upload failed', ['exception' => $e]);

            return redirect()->back()->withInput()
                ->with('error', 'Gagal mengunggah ke Google Drive. Silakan coba lagi.');
        }

        return redirect()->route('submissions.create')->with('success', 'Tugas berhasil dikirim!');
    }
}
