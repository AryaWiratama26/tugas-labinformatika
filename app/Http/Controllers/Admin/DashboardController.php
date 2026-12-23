<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LabClass;
use App\Models\Module;
use App\Models\Subject;
use App\Models\Submission;

class DashboardController extends Controller
{
    public function index()
    {
        $totalSubmissions = Submission::count();
        $totalSubjects = Subject::count();
        $totalModules = Module::count();
        $totalClasses = LabClass::count();
        $ungradedCount = Submission::visible()->ungraded()->count();
        $modulesToGrade = Module::with('subject')
            ->whereHas('submissions', fn ($q) => $q->visible()->ungraded())
            ->withCount([
                'submissions as ungraded_count' => fn ($q) => $q->visible()->ungraded(),
                'submissions as current_count' => fn ($q) => $q->visible()->latestRevision(),
            ])
            ->orderByDesc('ungraded_count')
            ->orderBy('id')
            ->take(5)
            ->get();
        $upcomingModules = Module::with('subject')
            ->visible()
            ->where('deadline', '>=', now())
            ->orderBy('deadline')
            ->take(4)
            ->get();
        $recentSubmissions = Submission::with(['subject', 'module', 'labClass'])->visible()->latest()->latest('id')->take(5)->get();

        return view('admin.dashboard', compact(
            'totalSubmissions', 'totalSubjects', 'totalModules', 'totalClasses',
            'ungradedCount', 'modulesToGrade', 'upcomingModules', 'recentSubmissions'
        ));
    }
}
