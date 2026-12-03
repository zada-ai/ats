<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Delegation;
use App\Models\Invitation;
use App\Models\OutboxMessage;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DelegationController extends Controller
{
    public function index(Request $request)
    {
        $token = $request->bearerToken();
        $user = $token ? User::where('api_token', hash('sha256', $token))->first() : null;

        $delegations = Delegation::with(['demand.employer', 'invitations.candidate'])->latest()->get();

        if ($user && $user->role === 'Candidate') {
            $delegations->each(function ($del) use ($user) {
                $filtered = $del->invitations->filter(function ($inv) use ($user) {
                    return $inv->candidate &&
                        ($inv->candidate->email === $user->email || $inv->candidate->full_name === $user->name);
                })->values();
                $del->setRelation('invitations', $filtered);
            });
        }

        return response()->json($delegations);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:140',
            'demand_id' => 'required|exists:demands,id',
            'trade' => 'required|string|max:80',
            'target_vacancies' => 'required|integer|min:1',
            'invitation_target' => 'required|integer|min:1',
            'interview_capacity' => 'required|integer|min:1',
            'venue' => 'required|string|max:140',
            'event_date' => 'required|date',
        ]);

        $delegation = Delegation::create([
            ...$validated,
            'timezone' => 'Asia/Karachi',
            'slot_duration_min' => 20,
            'confirmation_cutoff' => now()->addDays(3),
            'status' => 'Approved',
            'employer_panel' => ['Employer Panel Representative', 'Senior Trade Inspector'],
        ]);

        AuditLogger::log('Recruitment Manager', 'Recruiter', 'CREATE_DELEGATION', 'Delegation', 'DEL-'.$delegation->id, null, 'Approved', $delegation->title);

        return response()->json($delegation->load('demand'), 201);
    }

    public function invite(Request $request, Delegation $delegation)
    {
        $validated = $request->validate([
            'candidate_id' => 'required|exists:candidates,id',
            'slot_time' => 'required|string|max:30',
        ]);

        $confirmedCount = $delegation->invitations()->whereIn('rsvp_status', ['Invited', 'Confirmed'])->count();
        if ($confirmedCount >= $delegation->interview_capacity) {
            return response()->json(['message' => 'Interview capacity reached. Candidate placed on approved waitlist (AT-06).'], 422);
        }

        $app = Application::firstOrCreate(
            ['candidate_id' => $validated['candidate_id'], 'demand_id' => $delegation->demand_id],
            ['match_score' => 85, 'status' => 'Interview Scheduled']
        );
        $app->update(['status' => 'Interview Scheduled']);

        $token = 'FR-QR-'.rand(1000, 9999).'-'.rand(1000, 9999);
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

        AuditLogger::log('Tariq Mehmood', 'Recruiter', 'ISSUE_QR_INVITE', 'Invitation', $token, null, 'Invited', 'WhatsApp utility template sent');

        return response()->json($inv->load('candidate'), 201);
    }

    public function rsvp(Request $request, string $token)
    {
        $inv = Invitation::where('qr_token', $token)->firstOrFail();
        $validated = $request->validate([
            'rsvp_status' => 'required|in:Confirmed,Declined,Reschedule Requested',
        ]);

        $old = $inv->rsvp_status;
        $inv->update(['rsvp_status' => $validated['rsvp_status']]);

        AuditLogger::log($inv->candidate->full_name, 'Candidate', 'CANDIDATE_RSVP', 'Invitation', $token, $old, $validated['rsvp_status'], 'Candidate portal RSVP');

        return response()->json($inv->load('candidate'));
    }

    public function checkin(string $token)
    {
        $inv = Invitation::where('qr_token', $token)->firstOrFail();
        $old = $inv->attendance_status;
        $inv->update(['attendance_status' => 'Checked In', 'rsvp_status' => 'Confirmed']);

        AuditLogger::log('Check-in Desk', 'Recruiter', 'QR_CHECK_IN', 'Invitation', $token, $old, 'Checked In', 'QR token scanned at Rawalpindi center (no CNIC in token)');

        return response()->json($inv->load('candidate'));
    }

    public function assess(Request $request, Invitation $invitation)
    {
        $validated = $request->validate([
            'trade_test_score' => 'required|integer|min:0|max:100',
            'trade_test_notes' => 'nullable|string|max:400',
            'assessment_outcome' => 'required|in:Selected,Reserve,Further Assessment,Declined,Absent',
        ]);

        $old = $invitation->assessment_outcome;
        $invitation->update($validated);

        if ($validated['assessment_outcome'] === 'Selected') {
            $invitation->application->update(['status' => 'Employer Selected']);
        }

        AuditLogger::log('Employer Panel + Recruiter', 'Employer', 'TRADE_TEST_OUTCOME', 'Invitation', $invitation->qr_token, $old, $validated['assessment_outcome'], "Score: {$validated['trade_test_score']}/100");

        return response()->json($invitation->load('candidate'));
    }
}
