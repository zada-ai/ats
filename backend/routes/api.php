<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CandidateController;
use App\Http\Controllers\Api\V1\ClientCvController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DelegationController;
use App\Http\Controllers\Api\V1\DemandController;
use App\Http\Controllers\Api\V1\OperationsController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public endpoints (minimal, rate-limited)
    Route::get('/health', [DashboardController::class, 'health']);
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/auth/candidate/register-otp', [AuthController::class, 'registerOtp'])->middleware('throttle:candidate-otp');
    Route::post('/auth/candidate/register', [AuthController::class, 'registerCandidate'])->middleware('throttle:candidate-register');
    Route::get('/demands', [DemandController::class, 'index']);
    Route::post('/client-cvs', [ClientCvController::class, 'store'])->middleware('throttle:10,1');

    // Authenticated endpoints (Laravel Sanctum + Spatie Permissions + Policies)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::post('/auth/logout-all', [AuthController::class, 'logoutAll']);

        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->middleware('permission:dashboard.viewOwn|dashboard.viewAny');

        Route::get('/candidates', [CandidateController::class, 'index']);
        Route::post('/candidates', [CandidateController::class, 'store']);
        Route::get('/candidates/{candidate}', [CandidateController::class, 'show']);
        Route::get('/candidates/{candidate}/documents/checklist', [CandidateController::class, 'documentChecklist']);
        Route::post('/candidates/{candidate}/documents', [CandidateController::class, 'uploadDocument']);
        Route::get('/documents/{document}/versions', [CandidateController::class, 'documentVersions']);
        Route::get('/documents/{document}/download', [CandidateController::class, 'downloadDocument']);
        Route::post('/documents/{document}/assign', [CandidateController::class, 'assignVerifier']);
        Route::patch('/documents/{document}/review', [CandidateController::class, 'reviewDocument']);
        Route::post('/candidates/{candidate}/nadra-check', [CandidateController::class, 'nadraCheck']);

        Route::post('/demands', [DemandController::class, 'store']);
        Route::patch('/demands/{demand}', [DemandController::class, 'update']);
        Route::get('/demands/{demand}/matches', [DemandController::class, 'matches']);
        Route::post('/demands/{demand}/shortlist', [DemandController::class, 'shortlistCandidate']);
        Route::post('/applications/{application}/decide', [DemandController::class, 'decideApplication']);

        Route::get('/delegations', [DelegationController::class, 'index']);
        Route::post('/delegations', [DelegationController::class, 'store']);
        Route::post('/delegations/{delegation}/invite', [DelegationController::class, 'invite']);
        Route::post('/invitations/{token}/rsvp', [DelegationController::class, 'rsvp']);
        Route::post('/invitations/{token}/checkin', [DelegationController::class, 'checkin'])
            ->middleware('permission:delegations.checkin');
        Route::post('/invitations/{invitation}/assess', [DelegationController::class, 'assess']);

        Route::get('/processing', [OperationsController::class, 'processingIndex']);
        Route::patch('/processing/{processingCase}', [OperationsController::class, 'processingUpdate']);

        Route::get('/finance', [OperationsController::class, 'financeIndex']);
        Route::post('/finance/transactions', [OperationsController::class, 'financeStore']);
        Route::post('/finance/transactions/{transaction}/reverse', [OperationsController::class, 'financeReverse']);

        Route::get('/workflows', [OperationsController::class, 'workflowsIndex'])
            ->middleware('permission:workflows.viewAny');
        Route::post('/workflows/{rule}/toggle', [OperationsController::class, 'workflowToggle'])
            ->middleware('permission:workflows.toggle');

        Route::get('/outbox', [OperationsController::class, 'outboxIndex'])
            ->middleware('permission:outbox.viewAny');
        Route::get('/audit-logs', [OperationsController::class, 'auditIndex'])
            ->middleware('permission:audit.viewAny');
        Route::post('/ai-assistant', [OperationsController::class, 'aiAssistant'])
            ->middleware('throttle:30,1');

        Route::get('/client-cvs', [ClientCvController::class, 'index']);
        Route::get('/client-cvs/{submission}/download', [ClientCvController::class, 'download']);
        Route::post('/client-cvs/{submission}/contact', [ClientCvController::class, 'contact']);
    });
});
