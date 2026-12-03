<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ContactClientCvRequest;
use App\Http\Requests\Api\V1\StoreClientCvRequest;
use App\Models\ClientCvSubmission;
use App\Models\OutboxMessage;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ClientCvController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', ClientCvSubmission::class);
        $user = $request->user();
        $query = ClientCvSubmission::latest();

        if ($user->hasRole('Candidate')) {
            $query->where('user_id', $user->id)
                  ->whereNotNull('account_ownership_verified_at');
        }

        return response()->json($query->get());
    }

    public function store(StoreClientCvRequest $request)
    {
        $validated = $request->validated();
        $file = $request->file('cv_file');
        $storedPath = $file->store('client_cvs', 'local');
        $ref = 'CV-2026-'.random_int(1000, 9999);

        $user = $request->user('sanctum');

        $submission = ClientCvSubmission::create([
            'user_id' => $user?->id,
            'account_ownership_verified_at' => $user ? now() : null,
            'reference_code' => $ref,
            'full_name' => $validated['full_name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? $user?->email,
            'preferred_trade' => $validated['preferred_trade'],
            'experience_years' => $validated['experience_years'],
            'city' => $validated['city'],
            'cv_summary' => $validated['cv_summary'] ?? null,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $storedPath,
            'file_size_kb' => max(1, (int) round($file->getSize() / 1024)),
            'mime_type' => $file->getClientMimeType(),
            'status' => 'Submitted to Admin',
        ]);

        AuditLogger::log(
            $user?->name ?? $validated['full_name'],
            $user?->primaryRoleName() ?? 'Public Applicant',
            'CLIENT_SUBMIT_CV',
            'ClientCvSubmission',
            $ref,
            null,
            'Submitted to Admin',
            "Uploaded {$submission->file_name} ({$submission->file_size_kb} KB)"
        );

        return response()->json($submission, 201);
    }

    public function download(Request $request, ClientCvSubmission $submission)
    {
        $this->authorize('download', $submission);
        $user = $request->user();

        if (! Storage::disk('local')->exists($submission->file_path)) {
            return response()->json([
                'message' => 'Sample seeded CV preview (upload a real file in Client Portal to download binary).',
                'reference_code' => $submission->reference_code,
                'file_name' => $submission->file_name,
            ], 404);
        }

        AuditLogger::log(
            $user->name,
            $user->primaryRoleName(),
            'ADMIN_DOWNLOAD_CV',
            'ClientCvSubmission',
            $submission->reference_code,
            $submission->status,
            $submission->status,
            "Downloaded {$submission->file_name}"
        );

        return Storage::disk('local')->download($submission->file_path, $submission->file_name);
    }

    public function contact(ContactClientCvRequest $request, ClientCvSubmission $submission)
    {
        $this->authorize('contact', $submission);
        $user = $request->user();
        $validated = $request->validated();

        $old = $submission->status;
        $newStatus = $validated['status'] ?? 'Contacted';

        $submission->update([
            'status' => $newStatus,
            'contact_channel' => $validated['contact_channel'],
            'contact_message' => $validated['contact_message'],
            'contacted_by' => "{$user->name} ({$user->primaryRoleName()})",
            'contacted_at' => now(),
        ]);

        OutboxMessage::create([
            'event_id' => 'EVT-CV-'.strtoupper(Str::random(6)),
            'channel' => $validated['contact_channel'] === 'Phone Call' ? 'WhatsApp' : $validated['contact_channel'],
            'category' => 'utility',
            'recipient_masked' => substr($submission->phone, 0, 7).'****'.substr($submission->phone, -3),
            'template_name' => 'client_cv_response',
            'payload_summary' => $validated['contact_message'],
            'status' => 'Delivered',
            'cost_pkr' => $validated['contact_channel'] === 'Email' ? 0.03 : 4.20,
            'provider_ref' => 'msg.'.Str::random(10),
        ]);

        AuditLogger::log(
            $user->name,
            $user->primaryRoleName(),
            'ADMIN_CONTACT_CLIENT_CV',
            'ClientCvSubmission',
            $submission->reference_code,
            $old,
            $newStatus,
            "Contacted via {$validated['contact_channel']}"
        );

        return response()->json($submission);
    }
}
