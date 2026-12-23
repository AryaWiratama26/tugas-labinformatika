<?php

namespace App\Providers;

use App\Contracts\DriveUploader;
use App\Models\Submission;
use App\Services\GoogleDriveUploader;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(DriveUploader::class, GoogleDriveUploader::class);
    }

    public function boot(): void
    {
        View::composer('layouts.admin', function ($view) {
            $view->with('navUngradedCount', Submission::visible()->ungraded()->count());
        });

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->header('X-API-KEY') ?: $request->ip());
        });

        // Satu lab biasanya berbagi satu IP kampus, jadi batas per IP dibuat longgar
        // dan batas ketat dihitung per NIM.
        RateLimiter::for('submissions', function (Request $request) {
            $reject = fn () => redirect()->route('submissions.create')
                ->withInput($request->except('assignment_file'))
                ->with('error', __('submission.too_many'));

            $nim = $request->input('student_nim');
            $nim = is_string($nim) ? Str::lower(trim($nim)) : '';

            return [
                Limit::perMinute(60)->by('ip:'.$request->ip())->response($reject),
                Limit::perMinute(5)
                    ->by('nim:'.$request->ip().'|'.$nim)
                    ->response($reject),
            ];
        });
    }
}
