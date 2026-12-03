<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ClientCvSubmission;
use App\Models\OutboxMessage;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ClientCvController extends Controller
{
    private function resolveBearerUser(Request $request): ?User
    {
        $token = $request->bearerToken();
        return $token ? User::where('api_token', hash('sha256', $token))->first() : null;
    }

    public function index(Request $request)
    {
        $user = $this->resolveBearerUser($request);
        $query = ClientCvSubmission::latest();

        if ($user && $user->role === 'Candidate') {
            $query->where(function ($q) use ($user) {
                $q->where('email', $user->email)
                  ->orWhere('full_name', $user->name);
            });
        }

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'full_name' => 'required|string|max:120',
            'phone' => 'required|string|max:30',
            'email' => 'nullable|email|max:120',
            'preferred_trade' => 'required|string|max:80',
            'experience_years' => 'required|integer|min:0|max:45',
            'city' => 'required|string|max:60',
            'cv_summary' => 'nullable|string|max:1500',
            'cv_file' => 'required|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
        ]);

        $file = $request->file('cv_file');
        $storedPath = $file->store('client_cvs', 'local');
        $ref = 'CV-2026-'.rand(1000, 9999);

        $user = $this->resolveBearerUser($request);
        $submission = ClientCvSubmission::create([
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
            $validated['full_name'],
            'Client',
            'CLIENT_SUBMIT_CV',
            'ClientCvSubmission',
            $ref,
            null,
            'Submitted to Admin',
            "Uploaded {$submission->file_name} ({$submission->file_size_kb} KB)"
        );

        return response()->json($submission, 201);
    }

    public function download(ClientCvSubmission $submission)
    {
        if (! Storage::disk('local')->exists($submission->file_path)) {
            return response()->json([
                'message' => 'Sample seeded CV preview (upload a real file in Client Portal to download binary).',
                'reference_code' => $submission->reference_code,
                'file_name' => $submission->file_name,
            ], 404);
        }

        AuditLogger::log(
            'Super Admin',
            'Super Admin',
            'ADMIN_DOWNLOAD_CV',
            'ClientCvSubmission',
            $submission->reference_code,
            $submission->status,
            $submission->status,
            "Downloaded {$submission->file_name}"
        );

        return Storage::disk('local')->download($submission->file_path, $submission->file_name);
    }

    public function contact(Request $request, ClientCvSubmission $submission)
    {
        $validated = $request->validate([
            'contact_channel' => 'required|in:WhatsApp,Email,Phone Call',
            'contact_message' => 'required|string|max:600',
            'status' => 'nullable|in:Contacted,Shortlisted,Under Review',
        ]);

        $old = $submission->status;
        $newStatus = $validated['status'] ?? 'Contacted';

        $submission->update([
            'status' => $newStatus,
            'contact_channel' => $validated['contact_channel'],
            'contact_message' => $validated['contact_message'],
            'contacted_by' => 'Super Admin (Foreign Recruit)',
            'contacted_at' => now(),
        ]);

        if ($validated['contact_channel'] !== 'Phone Call') {
            $maskedPhone = strlen($submission->phone) > 6
                ? substr($submission->phone, 0, 6).'****'.substr($submission->phone, -3)
                : $submission->phone;

            OutboxMessage::create([
                'event_id' => 'EVT-CV-'.strtoupper(Str::random(6)),
                'channel' => $validated['contact_channel'],
                'category' => $validated['contact_channel'] === 'WhatsApp' ? 'utility' : 'ses',
                'recipient_masked' => $validated['contact_channel'] === 'Email'
                    ? ($submission->email ?? $maskedPhone)
                    : $maskedPhone,
                'template_name' => 'admin_cv_contact',
                'payload_summary' => "Admin contacted {$submission->full_name} ({$submission->reference_code}): ".Str::limit($validated['contact_message'], 90),
                'status' => 'Delivered',
                'cost_pkr' => $validated['contact_channel'] === 'WhatsApp' ? 4.20 : 0.03,
                'provider_ref' => 'msg.'.Str::random(10),
            ]);
        }

        AuditLogger::log(
            'Super Admin',
            'Super Admin',
            'ADMIN_CONTACT_CLIENT',
            'ClientCvSubmission',
            $submission->reference_code,
            $old,
            $newStatus,
            "{$validated['contact_channel']}: {$validated['contact_message']}"
        );

        return response()->json($submission);
    }
}
