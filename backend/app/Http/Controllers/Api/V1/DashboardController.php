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

class DashboardController extends Controller
{
    public function health()
    {
        return response()->json([
            'status' => 'ok',
            'system' => 'Foreign Recruit Smart Recruitment Automation System',
            'oep_licence' => '5355/RWP',
            'version' => 'v1.0',
            'adapters' => [
                'nadra' => ['mode' => 'Sandbox / Conditional', 'status' => 'Pending Institutional Onboarding'],
                'beoe' => ['mode' => 'Authorized Fallback Import', 'status' => 'Manual Verified Active'],
                'whatsapp' => ['mode' => 'Meta Cloud API', 'status' => 'Connected (Opt-in Enforced)'],
                'email' => ['mode' => 'Amazon SES', 'status' => 'SPF/DKIM/DMARC Active'],
                'ocr' => ['mode' => 'Local PaddleOCR/Tesseract', 'status' => 'Active'],
            ],
        ]);
    }

    public function index()
    {
        $totalCandidates = Candidate::count();
        $verifiedCandidates = Candidate::where('identity_verification_status', 'Officially verified')->count();
        $needsCorrection = CandidateDocument::where('verification_status', 'Needs correction')->count();
        $activeDemands = Demand::where('local_status', 'Active')->count();
        $openVacancies = Demand::where('local_status', 'Active')->sum('remaining_vacancies');
        $delegationCount = Delegation::count();
        $processingCount = ProcessingCase::count();
        $apiSpendPkr = FinanceTransaction::where('type', 'API Spend')->sum('amount_pkr');
        $feeReceiptsPkr = FinanceTransaction::where('type', 'Receipt')->where('status', 'Paid')->sum('amount_pkr');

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
                'messages_delivered' => OutboxMessage::where('status', 'Delivered')->count(),
            ],
            'funnel' => $funnel,
            'recent_audits' => AuditEvent::latest()->limit(6)->get(),
            'demands' => Demand::with('employer')->latest()->get(),
        ]);
    }
}
