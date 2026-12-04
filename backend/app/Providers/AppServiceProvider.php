<?php

namespace App\Providers;

use App\Models\Application;
use App\Models\Candidate;
use App\Models\CandidateDocument;
use App\Models\ClientCvSubmission;
use App\Models\Delegation;
use App\Models\Demand;
use App\Models\Employer;
use App\Models\FinanceTransaction;
use App\Models\ProcessingCase;
use App\Models\User;
use App\Policies\ApplicationPolicy;
use App\Policies\CandidateDocumentPolicy;
use App\Policies\CandidatePolicy;
use App\Policies\ClientCvSubmissionPolicy;
use App\Policies\DelegationPolicy;
use App\Policies\DemandPolicy;
use App\Policies\EmployerPolicy;
use App\Policies\FinanceTransactionPolicy;
use App\Policies\ProcessingCasePolicy;
use App\Services\Ocr\LocalTesseractOcrService;
use App\Services\Ocr\NullOcrFallbackService;
use App\Services\Ocr\OcrExtractorInterface;
use App\Support\CnicHasher;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(OcrExtractorInterface::class, function () {
            if (config('ats.ocr.driver') === 'tesseract') {
                $service = new LocalTesseractOcrService;
                if ($service->isAvailable()) {
                    return $service;
                }
            }

            return new NullOcrFallbackService;
        });
    }

    public function boot(): void
    {
        Gate::before(function (User $user, string $ability): ?bool {
            return $user->hasRole('Super Admin') ? true : null;
        });

        Gate::policy(Candidate::class, CandidatePolicy::class);
        Gate::policy(CandidateDocument::class, CandidateDocumentPolicy::class);
        Gate::policy(Employer::class, EmployerPolicy::class);
        Gate::policy(Demand::class, DemandPolicy::class);
        Gate::policy(Application::class, ApplicationPolicy::class);
        Gate::policy(Delegation::class, DelegationPolicy::class);
        Gate::policy(ProcessingCase::class, ProcessingCasePolicy::class);
        Gate::policy(FinanceTransaction::class, FinanceTransactionPolicy::class);
        Gate::policy(ClientCvSubmission::class, ClientCvSubmissionPolicy::class);

        RateLimiter::for('candidate-otp', function (Request $request) {
            $identifier = strtolower(trim((string) ($request->input('phone') ?: $request->input('email') ?: 'anon')));
            $cnicHash = $request->filled('cnic_raw')
                ? hash('sha256', CnicHasher::normalize((string) $request->input('cnic_raw')))
                : 'none';

            return [
                Limit::perMinute(5)->by('otp-ip:'.$request->ip()),
                Limit::perMinutes(15, 3)->by('otp-id:'.hash('sha256', $identifier.'|'.$cnicHash)),
            ];
        });

        RateLimiter::for('candidate-register', function (Request $request) {
            return [
                Limit::perMinute(5)->by('reg-ip:'.$request->ip()),
            ];
        });
    }
}
