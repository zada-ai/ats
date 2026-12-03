<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\DecideApplicationRequest;
use App\Http\Requests\Api\V1\ShortlistCandidateRequest;
use App\Http\Requests\Api\V1\StoreDemandRequest;
use App\Http\Requests\Api\V1\UpdateDemandRequest;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\Demand;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class DemandController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user('sanctum');

        // Public landing page: return only Active demands
        if (! $user) {
            return response()->json(
                Demand::with('employer:id,name,country,city')
                    ->where('local_status', 'Active')
                    ->latest()
                    ->get()
            );
        }

        if ($user->hasRole('Employer')) {
            if (! $user->employer_id || ! $user->employer_verified_at) {
                return response()->json([]);
            }

            return response()->json(
                Demand::with('employer')
                    ->withCount('applications')
                    ->where('employer_id', $user->employer_id)
                    ->latest()
                    ->get()
            );
        }

        if ($user->hasRole('Candidate')) {
            return response()->json(
                Demand::with('employer:id,name,country,city')
                    ->where('local_status', 'Active')
                    ->latest()
                    ->get()
            );
        }

        return response()->json(
            Demand::with('employer')->withCount('applications')->latest()->get()
        );
    }

    public function store(StoreDemandRequest $request)
    {
        $this->authorize('create', Demand::class);
        $user = $request->user();
        $validated = $request->validated();

        if ($user->hasRole('Employer')) {
            if (! $user->employer_id || ! $user->employer_verified_at) {
                return response()->json(['message' => 'Verified employer assignment required.'], 403);
            }
            $employerId = $user->employer_id;
        } else {
            if (empty($validated['employer_id'])) {
                return response()->json(['message' => 'The employer_id field is required.'], 422);
            }
            $employerId = $validated['employer_id'];
        }

        $permNo = $validated['beoe_permission_no'] ?? ('REQ-EMP-'.random_int(1000, 9999));

        $demand = Demand::create([
            ...$validated,
            'employer_id' => $employerId,
            'beoe_permission_no' => $permNo,
            'oep_licence' => '5355/RWP',
            'remaining_vacancies' => $validated['quantity'],
            'source_status' => 'Pending Verification',
            'local_status' => 'Pending Verification',
            'import_method' => $user->hasRole('Employer') ? 'Employer Portal Submission' : 'Staff Demand Import',
            'valid_until' => now()->addMonths(6),
            'last_synced_at' => now(),
        ]);

        AuditLogger::log(
            $user->name,
            $user->primaryRoleName(),
            'SUBMIT_MANPOWER_REQUEST',
            'Demand',
            $demand->beoe_permission_no,
            null,
            'Pending Verification',
            $demand->title
        );

        return response()->json($demand->load('employer'), 201);
    }

    public function update(UpdateDemandRequest $request, Demand $demand)
    {
        $this->authorize('update', $demand);
        $user = $request->user();
        $old = $demand->local_status;

        $demand->update($request->validated());

        AuditLogger::log(
            $user->name,
            $user->primaryRoleName(),
            'UPDATE_DEMAND_STATUS',
            'Demand',
            $demand->beoe_permission_no,
            $old,
            $demand->local_status,
            'Demand status updated'
        );

        return response()->json($demand->load('employer'));
    }

    public function matches(Demand $demand)
    {
        $this->authorize('match', $demand);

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

    public function decideApplication(DecideApplicationRequest $request, Application $application)
    {
        $this->authorize('decide', $application);
        $user = $request->user();
        $validated = $request->validated();

        $old = $application->status;
        $actor = $user->name;

        $application->update([
            'status' => $validated['status'],
            'recruiter_decision_reason' => $validated['reason'],
            'decided_by' => $actor,
            'decided_at' => now(),
        ]);

        AuditLogger::log($actor, $user->primaryRoleName(), 'RECRUITER_DECISION', 'Application', 'APP-'.$application->id, $old, $validated['status'], $validated['reason']);

        return response()->json($application->load(['candidate', 'demand']));
    }

    public function shortlistCandidate(ShortlistCandidateRequest $request, Demand $demand)
    {
        $this->authorize('shortlist', $demand);
        $user = $request->user();
        $validated = $request->validated();

        $app = Application::firstOrCreate(
            ['candidate_id' => $validated['candidate_id'], 'demand_id' => $demand->id],
            ['match_score' => $validated['match_score'] ?? 80, 'status' => 'Matched']
        );

        $old = $app->status;
        $actor = $user->name;
        $app->update([
            'status' => $validated['status'],
            'recruiter_decision_reason' => $validated['reason'],
            'decided_by' => $actor,
            'decided_at' => now(),
        ]);

        AuditLogger::log($actor, $user->primaryRoleName(), 'RECRUITER_DECISION', 'Application', 'APP-'.$app->id, $old, $validated['status'], $validated['reason']);

        return response()->json($app->load(['candidate', 'demand']));
    }
}
