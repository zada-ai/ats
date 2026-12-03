<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\Candidate;
use App\Models\Demand;
use App\Models\FinanceTransaction;
use App\Models\OutboxMessage;
use App\Models\ProcessingCase;
use App\Models\WorkflowRule;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class OperationsController extends Controller
{
    public function processingIndex()
    {
        return response()->json(
            ProcessingCase::with(['candidate', 'demand.employer', 'application'])->latest()->get()
        );
    }

    public function processingUpdate(Request $request, ProcessingCase $processingCase)
    {
        $old = "Med:{$processingCase->medical_status}/Visa:{$processingCase->visa_status}/Prot:{$processingCase->protector_status}";
        $processingCase->update($request->only([
            'offer_status', 'medical_status', 'medical_ref', 'visa_status', 'visa_ref',
            'protector_status', 'protector_ref', 'ticket_ref', 'follow_up_notes',
        ]));

        if ($processingCase->ticket_ref) {
            $processingCase->application->update(['status' => 'Ready for Deployment']);
        } elseif ($processingCase->protector_status === 'Cleared') {
            $processingCase->application->update(['status' => 'Protector']);
        } elseif ($processingCase->visa_status === 'Issued') {
            $processingCase->application->update(['status' => 'Visa']);
        }

        $new = "Med:{$processingCase->medical_status}/Visa:{$processingCase->visa_status}/Prot:{$processingCase->protector_status}";
        AuditLogger::log('Document / Visa Officer', 'Document / Visa Officer', 'UPDATE_PROCESSING', 'ProcessingCase', 'CASE-'.$processingCase->id, $old, $new, 'Stage milestone updated with evidence ref');

        return response()->json($processingCase->load(['candidate', 'demand.employer', 'application']));
    }

    public function financeIndex()
    {
        $txns = FinanceTransaction::with(['candidate', 'demand'])->latest()->get();
        $apiSpend = $txns->where('type', 'API Spend')->sum('amount_pkr');
        $receipts = $txns->where('type', 'Receipt')->where('status', 'Paid')->sum('amount_pkr');

        return response()->json([
            'transactions' => $txns,
            'summary' => [
                'api_spend_pkr' => (float) $apiSpend,
                'api_budget_cap_pkr' => 30000,
                'receipts_pkr' => (float) $receipts,
            ],
        ]);
    }

    public function financeStore(Request $request)
    {
        $validated = $request->validate([
            'candidate_id' => 'nullable|exists:candidates,id',
            'demand_id' => 'nullable|exists:demands,id',
            'type' => 'required|in:Fee Schedule,Invoice,Receipt,Refund,API Spend',
            'category' => 'required|string|max:100',
            'description' => 'required|string|max:200',
            'amount_pkr' => 'required|numeric|min:1',
        ]);

        $txn = FinanceTransaction::create([
            ...$validated,
            'currency' => 'PKR',
            'status' => $validated['type'] === 'Receipt' ? 'Paid' : 'Approved',
            'reference_no' => 'TXN-2026-'.rand(1000, 9999),
            'approved_by' => 'Asadullah Khan (Finance Officer)',
        ]);

        AuditLogger::log('Asadullah Khan', 'Finance Officer', 'CREATE_FINANCE_ENTRY', 'FinanceTransaction', $txn->reference_no, null, $txn->status, "PKR {$txn->amount_pkr} — {$txn->category}");

        return response()->json($txn->load(['candidate', 'demand']), 201);
    }

    public function financeReverse(FinanceTransaction $transaction)
    {
        if ($transaction->status === 'Reversed') {
            return response()->json(['message' => 'Already reversed.'], 422);
        }

        $reversal = FinanceTransaction::create([
            'candidate_id' => $transaction->candidate_id,
            'demand_id' => $transaction->demand_id,
            'type' => 'Reversal',
            'category' => 'Reversal of '.$transaction->reference_no,
            'description' => 'Append-only reversal entry: '.$transaction->description,
            'amount_pkr' => -1 * abs((float) $transaction->amount_pkr),
            'currency' => 'PKR',
            'status' => 'Approved',
            'reference_no' => 'REV-'.substr($transaction->reference_no, 0, 12).'-'.rand(10, 99),
            'approved_by' => 'Asadullah Khan (Finance Officer)',
            'reversal_of_id' => $transaction->id,
        ]);

        $transaction->update(['status' => 'Reversed']);

        AuditLogger::log('Asadullah Khan', 'Finance Officer', 'REVERSE_TRANSACTION', 'FinanceTransaction', $transaction->reference_no, 'Paid', 'Reversed', "Append-only reversal {$reversal->reference_no}");

        return response()->json($reversal, 201);
    }

    public function workflowsIndex()
    {
        return response()->json(WorkflowRule::orderBy('id')->get());
    }

    public function workflowToggle(WorkflowRule $rule)
    {
        $old = $rule->is_active ? 'Active' : 'Paused';
        $rule->update(['is_active' => ! $rule->is_active]);
        $new = $rule->is_active ? 'Active' : 'Paused';

        AuditLogger::log('Super Admin', 'Super Admin', 'TOGGLE_WORKFLOW_RULE', 'WorkflowRule', 'RULE-'.$rule->id, $old, $new, $rule->name);

        return response()->json($rule);
    }

    public function outboxIndex()
    {
        return response()->json(OutboxMessage::latest()->get());
    }

    public function auditIndex()
    {
        return response()->json(AuditEvent::latest()->limit(50)->get());
    }

    public function aiAssistant(Request $request)
    {
        $prompt = strtolower(trim($request->input('prompt', '')));
        $role = $request->input('role', 'Recruiter');

        if ($role === 'Candidate') {
            return response()->json([
                'reply' => 'Assalam-o-Alaikum! Aap ki application (FR-CND-1041) is waqt **Protectorate of Emigrants** stage par hai. Medical Fit (GAMCA-RWP-77210) aur KSA Visa issued ho chuka hai. Koi document upload karna ho to Candidate Portal ke "Documents" tab se upload karein.',
                'requires_approval' => false,
                'proposed_actions' => [],
            ]);
        }

        $welders = Candidate::where('preferred_trade', 'TIG Welder')->orderByDesc('experience_years')->get();
        $activeDemand = Demand::where('standardized_trade', 'TIG Welder')->where('local_status', 'Active')->first();

        $count = $welders->count();
        $estCost = round($count * 4.20, 2);

        return response()->json([
            'reply' => "Proposal ready for **{$activeDemand?->title}** (`{$activeDemand?->beoe_permission_no}`): Found **{$count} TIG Welders** in authorized talent pool. Estimated WhatsApp Utility invite cost: **PKR {$estCost}** ({$count} × PKR 4.20). Awaiting recruiter approval before sending.",
            'requires_approval' => true,
            'estimated_cost_pkr' => $estCost,
            'fairness_note' => 'Ranked by skills, experience & certifications only. Photo/religion/ethnicity/sex excluded.',
            'proposed_candidates' => $welders->map(fn ($c) => [
                'id' => $c->id,
                'code' => $c->candidate_code,
                'name' => $c->full_name,
                'experience' => $c->experience_years.' yrs',
                'verification' => $c->identity_verification_status,
            ])->values(),
        ]);
    }
}
