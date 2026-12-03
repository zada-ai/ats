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
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::middleware('role')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
    });

    Route::get('/health', [DashboardController::class, 'health']);
    Route::get('/dashboard', [DashboardController::class, 'index']);

    Route::get('/candidates', [CandidateController::class, 'index']);
    Route::post('/candidates', [CandidateController::class, 'store']);
    Route::get('/candidates/{candidate}', [CandidateController::class, 'show']);
    Route::post('/candidates/{candidate}/documents', [CandidateController::class, 'uploadDocument']);
    Route::patch('/documents/{document}/review', [CandidateController::class, 'reviewDocument']);
    Route::post('/candidates/{candidate}/nadra-check', [CandidateController::class, 'nadraCheck']);

    Route::get('/demands', [DemandController::class, 'index']);
    Route::post('/demands', [DemandController::class, 'store']);
    Route::patch('/demands/{demand}', [DemandController::class, 'update']);
    Route::get('/demands/{demand}/matches', [DemandController::class, 'matches']);
    Route::post('/demands/{demand}/shortlist', [DemandController::class, 'shortlistCandidate']);
    Route::post('/applications/{application}/decide', [DemandController::class, 'decideApplication']);

    Route::get('/delegations', [DelegationController::class, 'index']);
    Route::post('/delegations', [DelegationController::class, 'store']);
    Route::post('/delegations/{delegation}/invite', [DelegationController::class, 'invite']);
    Route::post('/invitations/{token}/rsvp', [DelegationController::class, 'rsvp']);
    Route::post('/invitations/{token}/checkin', [DelegationController::class, 'checkin']);
    Route::post('/invitations/{invitation}/assess', [DelegationController::class, 'assess']);

    Route::get('/processing', [OperationsController::class, 'processingIndex']);
    Route::patch('/processing/{processingCase}', [OperationsController::class, 'processingUpdate']);

    Route::get('/finance', [OperationsController::class, 'financeIndex']);
    Route::post('/finance/transactions', [OperationsController::class, 'financeStore']);
    Route::post('/finance/transactions/{transaction}/reverse', [OperationsController::class, 'financeReverse'])
        ->middleware('role:Super Admin');

    Route::get('/workflows', [OperationsController::class, 'workflowsIndex']);
    Route::post('/workflows/{rule}/toggle', [OperationsController::class, 'workflowToggle'])
        ->middleware('role:Super Admin');

    Route::get('/outbox', [OperationsController::class, 'outboxIndex']);
    Route::get('/audit-logs', [OperationsController::class, 'auditIndex']);
    Route::post('/ai-assistant', [OperationsController::class, 'aiAssistant']);

    Route::get('/client-cvs', [ClientCvController::class, 'index']);
    Route::post('/client-cvs', [ClientCvController::class, 'store']);
    Route::get('/client-cvs/{submission}/download', [ClientCvController::class, 'download']);
    Route::post('/client-cvs/{submission}/contact', [ClientCvController::class, 'contact'])
        ->middleware('role:Super Admin,Recruiter');
});
