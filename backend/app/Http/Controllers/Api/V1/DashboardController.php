<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\AuditEvent;
use App\Models\Candidate;
use App\Models\CandidateDocument;
use App\Models\Delegation;
use App\Models\Demand;
use App\Models\FinanceTransaction;
use App\Models\OutboxMessage;
use App\Models\ProcessingCase;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function health()
    {
        return response()->json([
            'status' => 'ok',
            'system' => 'Foreign Recruit Smart Recruitment Automation System',
            'version' => 'v1.0',
            'demo_mode' => ! app()->isProduction(),
        ]);
    }

    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->hasRole('Employer')) {
            $empId = $user->employer_verified_at ? $user->employer_id : null;
            $demands = $empId
                ? Demand::with('employer')->where('employer_id', $empId)->latest()->get()
                : collect();

            return response()->json([
                'oep_licence' => '5355/RWP',
                'kpis' => [
                    'active_demands' => $demands->where('local_status', 'Active')->count(),
                    'open_vacancies' => (int) $demands->where('local_status', 'Active')->sum('remaining_vacancies'),
                    'active_delegations' => $empId ? Delegation::whereHas('demand', fn ($q) => $q->where('employer_id', $empId))->count() : 0,
                ],
                'funnel' => [],
                'recent_audits' => [],
                'demands' => $demands,
            ]);
        }

        if ($user->hasRole('Candidate')) {
            $candidate = Candidate::where('user_id', $user->id)
                ->whereNotNull('account_ownership_verified_at')
                ->first();

            return response()->json([
                'oep_licence' => '5355/RWP',
                'kpis' => [
                    'total_candidates' => $candidate ? 1 : 0,
                    'active_demands' => Demand::where('local_status', 'Active')->count(),
                ],
                'funnel' => [],
                'recent_audits' => [],
                'demands' => Demand::with('employer')->where('local_status', 'Active')->latest()->get(),
            ]);
        }

        $totalCandidates = Candidate::count();
        $verifiedCandidates = Candidate::where('identity_verification_status', 'Officially verified')->count();
        $needsCorrection = CandidateDocument::where('verification_status', 'Needs correction')->count();
        $activeDemands = Demand::where('local_status', 'Active')->count();
        $openVacancies = Demand::where('local_status', 'Active')->sum('remaining_vacancies');
        $delegationCount = Delegation::count();
        $processingCount = ProcessingCase::count();

        $canFinance = $user->hasAnyPermission(['finance.viewAny']);
        $apiSpendPkr = $canFinance ? FinanceTransaction::where('type', 'API Spend')->sum('amount_pkr') : 0;
        $feeReceiptsPkr = $canFinance ? FinanceTransaction::where('type', 'Receipt')->where('status', 'Paid')->sum('amount_pkr') : 0;

        $funnel = [
            ['stage' => 'Talent Pool', 'count' => $totalCandidates],
            ['stage' => 'Matched', 'count' => Application::where('status', 'Matched')->count()],
            ['stage' => 'Shortlisted', 'count' => Application::where('status', 'Shortlisted')->count()],
            ['stage' => 'Interview', 'count' => Application::where('status', 'Interview Scheduled')->count()],
            ['stage' => 'Medical / Visa', 'count' => Application::whereIn('status', ['Medical', 'Visa', 'Protector'])->count()],
            ['stage' => 'Deployed', 'count' => Application::where('status', 'Deployed')->count()],
        ];

        return response()->json([
            'oep_licence' => '5355/RWP',
            'kpis' => [
                'total_candidates' => $totalCandidates,
                'verified_candidates' => $verifiedCandidates,
                'needs_correction' => $needsCorrection,
                'active_demands' => $activeDemands,
                'open_vacancies' => (int) $openVacancies,
                'active_delegations' => $delegationCount,
                'processing_cases' => $processingCount,
                'api_spend_pkr' => (float) $apiSpendPkr,
                'api_budget_cap_pkr' => 30000,
                'fee_receipts_pkr' => (float) $feeReceiptsPkr,
                'messages_delivered' => $user->hasPermissionTo('outbox.viewAny') ? OutboxMessage::where('status', 'Delivered')->count() : 0,
            ],
            'funnel' => $funnel,
            'recent_audits' => $user->hasPermissionTo('audit.viewAny') ? AuditEvent::latest()->limit(6)->get() : [],
            'demands' => Demand::with('employer')->latest()->get(),
        ]);
    }
}
