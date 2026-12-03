<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\Demand;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class DemandController extends Controller
{
    public function index()
    {
        return response()->json(
            Demand::with('employer')->withCount('applications')->latest()->get()
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'beoe_permission_no' => 'nullable|string|max:60|unique:demands,beoe_permission_no',
            'employer_id' => 'required|exists:employers,id',
            'title' => 'required|string|max:140',
            'standardized_trade' => 'required|string|max:80',
            'country' => 'required|string|max:60',
            'city' => 'nullable|string|max:60',
            'quantity' => 'required|integer|min:1|max:1000',
            'salary' => 'required|string|max:60',
            'currency' => 'required|string|max:10',
            'required_skills' => 'required|array|min:1',
            'min_experience_years' => 'required|integer|min:0|max:20',
        ]);

        $permNo = $validated['beoe_permission_no'] ?? ('REQ-EMP-'.rand(1000, 9999));

        $demand = Demand::create([
            ...$validated,
            'beoe_permission_no' => $permNo,
            'oep_licence' => '5355/RWP',
            'remaining_vacancies' => $validated['quantity'],
            'source_status' => 'Pending Verification',
            'local_status' => 'Pending Verification',
            'import_method' => 'Employer Portal Submission',
            'valid_until' => now()->addMonths(6),
            'last_synced_at' => now(),
        ]);

        AuditLogger::log('Employer Portal', 'Employer', 'SUBMIT_MANPOWER_REQUEST', 'Demand', $demand->beoe_permission_no, null, 'Pending Verification', $demand->title);

        return response()->json($demand->load('employer'), 201);
    }

    public function update(Request $request, Demand $demand)
    {
        $old = $demand->local_status;
        $demand->update($request->only(['local_status', 'source_status', 'remaining_vacancies']));
        AuditLogger::log('Super Admin', 'Super Admin', 'UPDATE_DEMAND_STATUS', 'Demand', $demand->beoe_permission_no, $old, $demand->local_status, 'Demand status updated');

        return response()->json($demand->load('employer'));
    }

    public function matches(Demand $demand)
    {
        if (in_array($demand->local_status, ['Expired', 'Cancelled'])) {
            return response()->json([
                'demand' => $demand->load('employer'),
                'blocked' => true,
                'reason' => "Demand {$demand->beoe_permission_no} is {$demand->local_status}. New invitations blocked per AT-04.",
                'matches' => [],
            ]);
        }

        $candidates = Candidate::all();
        $reqSkills = collect($demand->required_skills ?? []);

        $results = $candidates->map(function (Candidate $c) use ($demand, $reqSkills) {
            $existing = Application::where('candidate_id', $c->id)->where('demand_id', $demand->id)->first();

            $candSkills = collect($c->skills ?? []);
            $matchedSkills = $reqSkills->intersect($candSkills)->values()->all();
            $missingSkills = $reqSkills->diff($candSkills)->values()->all();

            $skillScore = $reqSkills->count() > 0 ? (count($matchedSkills) / $reqSkills->count()) * 60 : 40;
            $expScore = $c->experience_years >= $demand->min_experience_years ? 25 : max(5, ($c->experience_years / max(1, $demand->min_experience_years)) * 20);
            $tradeBonus = stripos($c->preferred_trade, $demand->standardized_trade) !== false || stripos($demand->standardized_trade, $c->preferred_trade) !== false ? 15 : 0;
            $score = min(99, (int) round($skillScore + $expScore + $tradeBonus));

            $missingEvidence = $missingSkills;
            if ($c->identity_verification_status !== 'Officially verified') {
                $missingEvidence[] = 'NADRA Verification '.$c->identity_verification_status;
            }

            return [
                'application_id' => $existing?->id,
                'application_status' => $existing?->status ?? 'Proposed',
                'recruiter_decision_reason' => $existing?->recruiter_decision_reason,
                'decided_by' => $existing?->decided_by,
                'candidate' => $c,
                'match_score' => $existing?->match_score ?? $score,
                'matched_skills' => $matchedSkills,
                'missing_evidence' => $missingEvidence,
                'fairness_guard' => 'Photo, religion, ethnicity, and sex excluded from scoring.',
            ];
        })->sortByDesc('match_score')->values();

        return response()->json([
            'demand' => $demand->load('employer'),
            'blocked' => false,
            'matches' => $results,
        ]);
    }

    public function decideApplication(Request $request, Application $application)
    {
        $validated = $request->validate([
            'status' => 'required|in:Shortlisted,On Hold,Not Selected,Reserve,Interview Scheduled',
            'reason' => 'required|string|max:300',
            'actor' => 'nullable|string|max:80',
        ]);

        $old = $application->status;
        $actor = $validated['actor'] ?? 'Tariq Mehmood (Recruiter)';

        $application->update([
            'status' => $validated['status'],
            'recruiter_decision_reason' => $validated['reason'],
            'decided_by' => $actor,
            'decided_at' => now(),
        ]);

        AuditLogger::log($actor, 'Recruiter', 'RECRUITER_DECISION', 'Application', 'APP-'.$application->id, $old, $validated['status'], $validated['reason']);

        return response()->json($application->load(['candidate', 'demand']));
    }

    public function shortlistCandidate(Request $request, Demand $demand)
    {
        $validated = $request->validate([
            'candidate_id' => 'required|exists:candidates,id',
            'status' => 'required|in:Shortlisted,On Hold,Not Selected,Reserve,Interview Scheduled',
            'reason' => 'required|string|max:300',
            'match_score' => 'nullable|integer|min:0|max:100',
        ]);

        $app = Application::firstOrCreate(
            ['candidate_id' => $validated['candidate_id'], 'demand_id' => $demand->id],
            ['match_score' => $validated['match_score'] ?? 80, 'status' => 'Matched']
        );

        $old = $app->status;
        $actor = 'Tariq Mehmood (Recruiter)';
        $app->update([
            'status' => $validated['status'],
            'recruiter_decision_reason' => $validated['reason'],
            'decided_by' => $actor,
            'decided_at' => now(),
        ]);

        AuditLogger::log($actor, 'Recruiter', 'RECRUITER_DECISION', 'Application', 'APP-'.$app->id, $old, $validated['status'], $validated['reason']);

        return response()->json($app->load(['candidate', 'demand']));
    }
}
