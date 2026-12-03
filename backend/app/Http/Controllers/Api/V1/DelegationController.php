<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AssessInvitationRequest;
use App\Http\Requests\Api\V1\InviteDelegationRequest;
use App\Http\Requests\Api\V1\RsvpInvitationRequest;
use App\Http\Requests\Api\V1\StoreDelegationRequest;
use App\Models\Application;
use App\Models\Delegation;
use App\Models\Invitation;
use App\Models\OutboxMessage;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DelegationController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Delegation::class);
        $user = $request->user();

        $query = Delegation::with(['demand.employer', 'invitations.candidate'])->latest();

        if ($user->hasRole('Employer')) {
            if (! $user->employer_id || ! $user->employer_verified_at) {
                return response()->json([]);
            }
            $query->whereHas('demand', fn ($q) => $q->where('employer_id', $user->employer_id));
        }

        $delegations = $query->get();

        if ($user->hasRole('Candidate')) {
            $delegations = $delegations->map(function ($del) use ($user) {
                $filtered = $del->invitations->filter(function ($inv) use ($user) {
                    return $inv->candidate
                        && $inv->candidate->user_id !== null
                        && (int) $inv->candidate->user_id === (int) $user->id
                        && $inv->candidate->account_ownership_verified_at !== null;
                })->values();
                $del->setRelation('invitations', $filtered);

                return $del;
            })->filter(fn ($del) => $del->invitations->isNotEmpty())->values();
        }

        return response()->json($delegations);
    }

    public function store(StoreDelegationRequest $request)
    {
        $this->authorize('create', Delegation::class);
        $user = $request->user();
        $validated = $request->validated();

        $delegation = Delegation::create([
            ...$validated,
            'timezone' => 'Asia/Karachi',
            'slot_duration_min' => 20,
            'confirmation_cutoff' => now()->addDays(3),
            'status' => 'Approved',
            'employer_panel' => ['Employer Panel Representative', 'Senior Trade Inspector'],
        ]);

        AuditLogger::log(
            $user->name,
            $user->primaryRoleName(),
            'CREATE_DELEGATION',
            'Delegation',
            'DEL-'.$delegation->id,
            null,
            'Approved',
            $delegation->title
        );

        return response()->json($delegation->load('demand'), 201);
    }

    public function invite(InviteDelegationRequest $request, Delegation $delegation)
    {
        $this->authorize('invite', $delegation);
        $user = $request->user();
        $validated = $request->validated();

        $confirmedCount = $delegation->invitations()->whereIn('rsvp_status', ['Invited', 'Confirmed'])->count();
        if ($confirmedCount >= $delegation->interview_capacity) {
            return response()->json(['message' => 'Interview capacity reached. Candidate placed on approved waitlist (AT-06).'], 422);
        }

        $app = Application::firstOrCreate(
            ['candidate_id' => $validated['candidate_id'], 'demand_id' => $delegation->demand_id],
            ['match_score' => 85, 'status' => 'Interview Scheduled']
        );
        $app->update(['status' => 'Interview Scheduled']);

        $token = 'FR-QR-'.random_int(1000, 9999).'-'.random_int(1000, 9999);
        $inv = Invitation::create([
            'delegation_id' => $delegation->id,
            'candidate_id' => $validated['candidate_id'],
            'application_id' => $app->id,
            'qr_token' => $token,
            'slot_time' => $validated['slot_time'],
            'rsvp_status' => 'Invited',
            'attendance_status' => 'Pending',
            'assessment_outcome' => 'Pending',
            'channel' => 'WhatsApp',
            'delivered_at' => now(),
        ]);

        OutboxMessage::create([
            'event_id' => 'EVT-INV-'.strtoupper(Str::random(6)),
            'channel' => 'WhatsApp',
            'category' => 'utility',
            'recipient_masked' => $inv->candidate->phone,
            'template_name' => 'interview_invite_qr_'.$inv->candidate->language,
            'payload_summary' => "QR pass {$token} for {$delegation->title} at {$validated['slot_time']} (No CNIC in QR)",
            'status' => 'Delivered',
            'cost_pkr' => 4.20,
            'provider_ref' => 'wamid.'.Str::random(10),
        ]);

        AuditLogger::log(
            $user->name,
            $user->primaryRoleName(),
            'ISSUE_QR_INVITE',
            'Invitation',
            $token,
            null,
            'Invited',
            'WhatsApp utility template sent'
        );

        return response()->json($inv->load('candidate'), 201);
    }

    public function rsvp(RsvpInvitationRequest $request, string $token)
    {
        $inv = Invitation::with('candidate')->where('qr_token', $token)->firstOrFail();
        $this->authorize('rsvp', $inv);
        $user = $request->user();
        $validated = $request->validated();

        $old = $inv->rsvp_status;
        $inv->update(['rsvp_status' => $validated['rsvp_status']]);

        AuditLogger::log(
            $user->name,
            $user->primaryRoleName(),
            'CANDIDATE_RSVP',
            'Invitation',
            $token,
            $old,
            $validated['rsvp_status'],
            'Candidate portal RSVP'
        );

        return response()->json($inv->load('candidate'));
    }

    public function checkin(Request $request, string $token)
    {
        $user = $request->user();
        $inv = Invitation::where('qr_token', $token)->firstOrFail();
        $old = $inv->attendance_status;
        $inv->update(['attendance_status' => 'Checked In', 'rsvp_status' => 'Confirmed']);

        AuditLogger::log(
            $user->name,
            $user->primaryRoleName(),
            'QR_CHECK_IN',
            'Invitation',
            $token,
            $old,
            'Checked In',
            'QR token scanned at check-in desk (no CNIC in token)'
        );

        return response()->json($inv->load('candidate'));
    }

    public function assess(AssessInvitationRequest $request, Invitation $invitation)
    {
        $this->authorize('assess', $invitation);
        $user = $request->user();
        $validated = $request->validated();

        $old = $invitation->assessment_outcome;
        $invitation->update($validated);

        if ($validated['assessment_outcome'] === 'Selected') {
            $invitation->application->update(['status' => 'Employer Selected']);
        }

        AuditLogger::log(
            $user->name,
            $user->primaryRoleName(),
            'TRADE_TEST_OUTCOME',
            'Invitation',
            $invitation->qr_token,
            $old,
            $validated['assessment_outcome'],
            "Score: {$validated['trade_test_score']}/100"
        );

        return response()->json($invitation->load('candidate'));
    }
}
