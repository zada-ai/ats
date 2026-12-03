<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\AuditEvent;
use App\Models\Candidate;
use App\Models\CandidateDocument;
use App\Models\ClientCvSubmission;
use App\Models\Delegation;
use App\Models\Demand;
use App\Models\Employer;
use App\Models\FinanceTransaction;
use App\Models\Invitation;
use App\Models\OutboxMessage;
use App\Models\ProcessingCase;
use App\Models\User;
use App\Models\WorkflowRule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        if (app()->isProduction()) {
            return;
        }

        $alJubail = Employer::create([
            'name' => 'Al-Jubail Petrochemical Contracting Co.',
            'country' => 'Saudi Arabia',
            'city' => 'Jubail',
            'contact_name' => 'Eng. Tariq Al-Qahtani',
            'contact_email' => 't.qahtani@aljubail-petro.example',
            'commercial_terms' => '2-year renewable contract, free accommodation, transport & medical',
            'status' => 'Active',
        ]);

        $emiratesBuild = Employer::create([
            'name' => 'Emirates Heavy Civil & Infra LLC',
            'country' => 'UAE',
            'city' => 'Abu Dhabi',
            'contact_name' => 'Rashid Al-Mansoori',
            'contact_email' => 'recruitment@emiratescivil.example',
            'commercial_terms' => '2-year contract, overtime as per UAE labour law, housing provided',
            'status' => 'Active',
        ]);

        $dohaMep = Employer::create([
            'name' => 'Doha Gulf MEP Services WLL',
            'country' => 'Qatar',
            'city' => 'Doha',
            'contact_name' => 'Faisal Al-Thani',
            'contact_email' => 'hr@dohamep.example',
            'commercial_terms' => '2-year contract, food allowance + camp accommodation',
            'status' => 'Active',
        ]);

        $demandWelder = Demand::create([
            'oep_licence' => '5355/RWP',
            'beoe_permission_no' => 'BEOE-RWP-2026-8841',
            'employer_id' => $alJubail->id,
            'title' => 'TIG / 6G Pipe Welder — Petrochemical Shutdown',
            'standardized_trade' => 'TIG Welder',
            'country' => 'Saudi Arabia',
            'city' => 'Jubail',
            'quantity' => 100,
            'remaining_vacancies' => 76,
            'salary' => '2,800 - 3,400',
            'currency' => 'SAR',
            'benefits' => 'Accommodation + Food Allowance + Return Ticket',
            'required_skills' => ['TIG', '6G', 'Carbon Steel', 'Stainless Steel', 'Blueprint Reading'],
            'min_experience_years' => 3,
            'required_certs' => ['6G Trade Test', 'Valid Passport', 'Police Clearance'],
            'source_status' => 'Approved',
            'local_status' => 'Active',
            'import_method' => 'Manual Authorized Import (Permission Letter Verified)',
            'valid_until' => now()->addMonths(4),
            'last_synced_at' => now()->subHours(2),
        ]);

        $demandCrane = Demand::create([
            'oep_licence' => '5355/RWP',
            'beoe_permission_no' => 'BEOE-RWP-2026-8904',
            'employer_id' => $emiratesBuild->id,
            'title' => 'Heavy Mobile Crane Operator (50T–120T)',
            'standardized_trade' => 'Heavy Equipment Operator',
            'country' => 'UAE',
            'city' => 'Abu Dhabi',
            'quantity' => 35,
            'remaining_vacancies' => 28,
            'salary' => '3,200 - 3,800',
            'currency' => 'AED',
            'benefits' => 'Shared Camp + Medical + Overtime',
            'required_skills' => ['Mobile Crane', 'Rigging', 'Load Chart', 'Safety Signals'],
            'min_experience_years' => 4,
            'required_certs' => ['HTV / Crane Licence', 'Valid Passport'],
            'source_status' => 'Approved',
            'local_status' => 'Active',
            'import_method' => 'Manual Authorized Import (Permission Letter Verified)',
            'valid_until' => now()->addMonths(3),
            'last_synced_at' => now()->subHours(5),
        ]);

        $demandElectrician = Demand::create([
            'oep_licence' => '5355/RWP',
            'beoe_permission_no' => 'BEOE-RWP-2026-8712',
            'employer_id' => $dohaMep->id,
            'title' => 'Industrial MEP Electrician (LV/MV)',
            'standardized_trade' => 'Industrial Electrician',
            'country' => 'Qatar',
            'city' => 'Doha',
            'quantity' => 40,
            'remaining_vacancies' => 40,
            'salary' => '2,200 - 2,600',
            'currency' => 'QAR',
            'benefits' => 'Housing + Transport + Food',
            'required_skills' => ['LV Switchgear', 'Cable Termination', 'Conduit Bending', 'DB Dressing'],
            'min_experience_years' => 2,
            'required_certs' => ['DAE / Technical Diploma', 'Valid Passport'],
            'source_status' => 'Expired',
            'local_status' => 'Expired',
            'import_method' => 'Manual Authorized Import',
            'valid_until' => now()->subDays(5),
            'last_synced_at' => now()->subDays(1),
        ]);

        $candidatesData = [
            [
                'candidate_code' => 'FR-CND-1041',
                'full_name' => 'Muhammad Usman Tariq',
                'father_name' => 'Tariq Mahmood',
                'phone' => '+92 300 ****412',
                'email' => 'usman.tariq@example.pk',
                'preferred_trade' => 'TIG Welder',
                'sub_trades' => ['6G Welder', 'MIG/ARC'],
                'experience_years' => 6,
                'preferred_countries' => ['Saudi Arabia', 'UAE'],
                'availability' => 'Immediate',
                'cnic_masked' => '37405-****821-7',
                'cnic_hash' => hash('sha256', '37405-1111821-7'),
                'passport_no_masked' => 'PK****8821',
                'passport_expiry' => '2029-08-14',
                'city' => 'Rawalpindi',
                'language' => 'en',
                'status' => 'Available Talent Pool',
                'identity_verification_status' => 'Officially verified',
                'nadra_ref' => 'NADRA-SBX-992104',
                'nadra_checked_at' => now()->subDays(2),
                'cv_summary' => '6 years Saudi Aramco contractor shutdown experience in TIG & 6G carbon/stainless steel piping.',
                'skills' => ['TIG', '6G', 'Carbon Steel', 'Stainless Steel', 'Blueprint Reading'],
                'certifications' => ['6G Trade Test', 'Valid Passport', 'Police Clearance'],
            ],
            [
                'candidate_code' => 'FR-CND-1042',
                'full_name' => 'Bilal Ahmed Qureshi',
                'father_name' => 'Nisar Ahmed',
                'phone' => '+92 312 ****905',
                'email' => 'bilal.qureshi@example.pk',
                'preferred_trade' => 'TIG Welder',
                'sub_trades' => ['ARC Welder', 'Pipe Fitter'],
                'experience_years' => 4,
                'preferred_countries' => ['Saudi Arabia', 'Qatar'],
                'availability' => 'Immediate',
                'cnic_masked' => '37405-****319-1',
                'cnic_hash' => hash('sha256', '37405-2222319-1'),
                'passport_no_masked' => 'PK****4109',
                'passport_expiry' => '2028-11-22',
                'city' => 'Taxila',
                'language' => 'ur',
                'status' => 'Available Talent Pool',
                'identity_verification_status' => 'Pending',
                'nadra_ref' => null,
                'nadra_checked_at' => null,
                'cv_summary' => '4 years Heavy Mechanical Complex Taxila + 2 years Qatar refinery maintenance TIG/ARC.',
                'skills' => ['TIG', '6G', 'Carbon Steel'],
                'certifications' => ['6G Trade Test', 'Valid Passport'],
            ],
            [
                'candidate_code' => 'FR-CND-1043',
                'full_name' => 'Kamran Raza Abbasi',
                'father_name' => 'Ghulam Murtaza',
                'phone' => '+92 333 ****774',
                'email' => 'kamran.abbasi@example.pk',
                'preferred_trade' => 'TIG Welder',
                'sub_trades' => ['6G', 'MIG'],
                'experience_years' => 5,
                'preferred_countries' => ['Saudi Arabia'],
                'availability' => '2 Weeks Notice',
                'cnic_masked' => '61101-****502-3',
                'cnic_hash' => hash('sha256', '61101-3333502-3'),
                'passport_no_masked' => 'PK****7734',
                'passport_expiry' => '2027-03-10',
                'city' => 'Islamabad',
                'language' => 'en',
                'status' => 'Review',
                'identity_verification_status' => 'Mismatch',
                'nadra_ref' => 'NADRA-SBX-992188',
                'nadra_checked_at' => now()->subDays(1),
                'cv_summary' => '5 years structural & pipe welding across UAE and Pakistan fertilizer plants.',
                'skills' => ['TIG', '6G', 'Stainless Steel', 'Blueprint Reading'],
                'certifications' => ['Valid Passport'],
            ],
            [
                'candidate_code' => 'FR-CND-1044',
                'full_name' => 'Zeeshan Haider',
                'father_name' => 'Akhtar Hussain',
                'phone' => '+92 345 ****118',
                'email' => 'zeeshan.h@example.pk',
                'preferred_trade' => 'TIG Welder',
                'sub_trades' => ['Structural Welder'],
                'experience_years' => 3,
                'preferred_countries' => ['Saudi Arabia', 'Oman'],
                'availability' => 'Immediate',
                'cnic_masked' => '37401-****664-9',
                'cnic_hash' => hash('sha256', '37401-4444664-9'),
                'passport_no_masked' => 'PK****2901',
                'passport_expiry' => '2030-01-19',
                'city' => 'Chakwal',
                'language' => 'ur',
                'status' => 'Available Talent Pool',
                'identity_verification_status' => 'Officially verified',
                'nadra_ref' => 'NADRA-SBX-992201',
                'nadra_checked_at' => now()->subDays(3),
                'cv_summary' => '3 years domestic pipeline fabrication & TIG root pass specialist.',
                'skills' => ['TIG', 'Carbon Steel'],
                'certifications' => ['6G Trade Test', 'Valid Passport', 'Police Clearance'],
            ],
            [
                'candidate_code' => 'FR-CND-1045',
                'full_name' => 'Fawad Ali Khan',
                'father_name' => 'Sajid Ali Khan',
                'phone' => '+92 321 ****550',
                'email' => 'fawad.khan@example.pk',
                'preferred_trade' => 'Heavy Equipment Operator',
                'sub_trades' => ['Mobile Crane', 'Excavator'],
                'experience_years' => 7,
                'preferred_countries' => ['UAE', 'Saudi Arabia'],
                'availability' => 'Immediate',
                'cnic_masked' => '17301-****912-5',
                'cnic_hash' => hash('sha256', '17301-5555912-5'),
                'passport_no_masked' => 'PK****6310',
                'passport_expiry' => '2029-05-05',
                'city' => 'Peshawar',
                'language' => 'en',
                'status' => 'Available Talent Pool',
                'identity_verification_status' => 'Officially verified',
                'nadra_ref' => 'NADRA-SBX-992310',
                'nadra_checked_at' => now()->subDays(4),
                'cv_summary' => '7 years Tadano & Liebherr 80T-120T mobile crane operation in Dubai & Abu Dhabi.',
                'skills' => ['Mobile Crane', 'Rigging', 'Load Chart', 'Safety Signals'],
                'certifications' => ['HTV / Crane Licence', 'Valid Passport'],
            ],
            [
                'candidate_code' => 'FR-CND-1046',
                'full_name' => 'Sajjad Hussain Malik',
                'father_name' => 'M. Yaqoob Malik',
                'phone' => '+92 301 ****289',
                'email' => 'sajjad.malik@example.pk',
                'preferred_trade' => 'TIG Welder',
                'sub_trades' => ['6G', 'SMAW'],
                'experience_years' => 8,
                'preferred_countries' => ['Saudi Arabia', 'UAE'],
                'availability' => 'Immediate',
                'cnic_masked' => '38403-****447-1',
                'cnic_hash' => hash('sha256', '38403-6666447-1'),
                'passport_no_masked' => 'PK****9044',
                'passport_expiry' => '2028-09-30',
                'city' => 'Sargodha',
                'language' => 'ur',
                'status' => 'Available Talent Pool',
                'identity_verification_status' => 'Officially verified',
                'nadra_ref' => 'NADRA-SBX-992405',
                'nadra_checked_at' => now()->subDays(5),
                'cv_summary' => '8 years senior 6G TIG/SMAW welder in Jubail & Yanbu petrochemical plants.',
                'skills' => ['TIG', '6G', 'Carbon Steel', 'Stainless Steel', 'Blueprint Reading'],
                'certifications' => ['6G Trade Test', 'Valid Passport', 'Police Clearance'],
            ],
            [
                'candidate_code' => 'FR-CND-1047',
                'full_name' => 'Adnan Farooq',
                'father_name' => 'Farooq Azam',
                'phone' => '+92 334 ****601',
                'email' => 'adnan.farooq@example.pk',
                'preferred_trade' => 'Industrial Electrician',
                'sub_trades' => ['LV Technician'],
                'experience_years' => 4,
                'preferred_countries' => ['Qatar', 'UAE'],
                'availability' => 'Immediate',
                'cnic_masked' => '37405-****190-3',
                'cnic_hash' => hash('sha256', '37405-7777190-3'),
                'passport_no_masked' => 'PK****3318',
                'passport_expiry' => '2029-12-01',
                'city' => 'Rawalpindi',
                'language' => 'en',
                'status' => 'Needs Correction',
                'identity_verification_status' => 'Pending',
                'nadra_ref' => null,
                'nadra_checked_at' => null,
                'cv_summary' => '4 years DAE Electrical industrial panel wiring and cable glanding.',
                'skills' => ['LV Switchgear', 'Cable Termination', 'DB Dressing'],
                'certifications' => ['DAE / Technical Diploma'],
            ],
            [
                'candidate_code' => 'FR-CND-1048',
                'full_name' => 'Salman Haider',
                'father_name' => 'Haider Ali',
                'phone' => '+92 302 ****920',
                'email' => 'client@example.pk',
                'preferred_trade' => 'TIG Welder',
                'sub_trades' => ['6G Welder'],
                'experience_years' => 5,
                'preferred_countries' => ['Saudi Arabia', 'UAE'],
                'availability' => 'Immediate',
                'cnic_masked' => '37405-****410-9',
                'cnic_hash' => hash('sha256', '37405-8888410-9'),
                'passport_no_masked' => 'PK****5120',
                'passport_expiry' => '2030-04-15',
                'city' => 'Rawalpindi',
                'language' => 'en',
                'status' => 'Available Talent Pool',
                'identity_verification_status' => 'Pending',
                'nadra_ref' => null,
                'nadra_checked_at' => null,
                'cv_summary' => '5 years Aramco & SABIC shutdown 6G TIG welding experience.',
                'skills' => ['TIG', '6G', 'Carbon Steel'],
                'certifications' => ['6G Trade Test', 'Valid Passport'],
            ],
        ];

        $candidates = [];
        foreach ($candidatesData as $data) {
            $data['consent_version'] = 'v2.1-2026';
            $data['consent_at'] = now()->subDays(rand(2, 10));
            $data['whatsapp_opt_in'] = true;
            $c = Candidate::create($data);
            $candidates[] = $c;

            CandidateDocument::create([
                'candidate_id' => $c->id,
                'doc_type' => 'CNIC Front + Back',
                'file_name' => strtolower(str_replace(' ', '_', $c->full_name)).'_cnic.jpg',
                'file_hash' => hash('sha256', $c->candidate_code.'cnic'),
                'ocr_status' => 'Extracted',
                'ocr_confidence' => $c->identity_verification_status === 'Mismatch' ? 68 : 96,
                'extracted_fields' => [
                    'cnic_masked' => $c->cnic_masked,
                    'name' => $c->full_name,
                    'father_name' => $c->father_name,
                    'expiry' => '2032-06-15',
                ],
                'verification_status' => $c->identity_verification_status === 'Officially verified'
                    ? 'Officially verified'
                    : ($c->identity_verification_status === 'Mismatch' ? 'Needs correction' : 'OCR extracted'),
                'expiry_date' => '2032-06-15',
                'reviewer_name' => $c->identity_verification_status === 'Officially verified' ? 'Zainab Raza (Doc Officer)' : null,
                'reviewed_at' => $c->identity_verification_status === 'Officially verified' ? now()->subDays(1) : null,
                'notes' => $c->identity_verification_status === 'Mismatch' ? 'Father name spelling mismatch between CNIC OCR and form entry.' : null,
            ]);

            CandidateDocument::create([
                'candidate_id' => $c->id,
                'doc_type' => 'Passport Biodata',
                'file_name' => strtolower(str_replace(' ', '_', $c->full_name)).'_passport.pdf',
                'file_hash' => hash('sha256', $c->candidate_code.'passport'),
                'ocr_status' => 'Extracted',
                'ocr_confidence' => 95,
                'extracted_fields' => [
                    'passport_masked' => $c->passport_no_masked,
                    'mrz_checksum' => 'Valid (Local Check Only)',
                    'expiry' => $c->passport_expiry?->format('Y-m-d'),
                ],
                'verification_status' => $c->status === 'Needs Correction' ? 'Needs correction' : 'Staff reviewed',
                'expiry_date' => $c->passport_expiry,
                'reviewer_name' => 'Zainab Raza (Doc Officer)',
                'reviewed_at' => now()->subDays(1),
            ]);
        }

        $app1 = Application::create([
            'candidate_id' => $candidates[0]->id,
            'demand_id' => $demandWelder->id,
            'match_score' => 96,
            'match_explanation' => [
                'matched_skills' => ['TIG', '6G', 'Carbon Steel', 'Stainless Steel', 'Blueprint Reading'],
                'experience' => '6 yrs (Req: 3+ yrs)',
                'verified_certs' => ['6G Trade Test', 'Valid Passport', 'Police Clearance'],
            ],
            'missing_evidence' => [],
            'status' => 'Protector',
            'recruiter_decision_reason' => 'All 5 required skills + Gulf Aramco shutdown experience verified.',
            'decided_by' => 'Tariq Mehmood (Recruiter)',
            'decided_at' => now()->subDays(4),
        ]);

        $app2 = Application::create([
            'candidate_id' => $candidates[5]->id,
            'demand_id' => $demandWelder->id,
            'match_score' => 94,
            'match_explanation' => [
                'matched_skills' => ['TIG', '6G', 'Carbon Steel', 'Stainless Steel', 'Blueprint Reading'],
                'experience' => '8 yrs (Req: 3+ yrs)',
                'verified_certs' => ['6G Trade Test', 'Valid Passport', 'Police Clearance'],
            ],
            'missing_evidence' => [],
            'status' => 'Interview Scheduled',
            'recruiter_decision_reason' => 'Senior 6G welder approved for Rawalpindi delegation.',
            'decided_by' => 'Tariq Mehmood (Recruiter)',
            'decided_at' => now()->subDays(2),
        ]);

        $app3 = Application::create([
            'candidate_id' => $candidates[1]->id,
            'demand_id' => $demandWelder->id,
            'match_score' => 82,
            'match_explanation' => [
                'matched_skills' => ['TIG', '6G', 'Carbon Steel'],
                'experience' => '4 yrs (Req: 3+ yrs)',
                'verified_certs' => ['6G Trade Test', 'Valid Passport'],
            ],
            'missing_evidence' => ['Police Clearance', 'NADRA Verification Pending'],
            'status' => 'Shortlisted',
            'recruiter_decision_reason' => 'Strong trade profile; police clearance requested prior to delegation.',
            'decided_by' => 'Tariq Mehmood (Recruiter)',
            'decided_at' => now()->subDays(1),
        ]);

        $app4 = Application::create([
            'candidate_id' => $candidates[2]->id,
            'demand_id' => $demandWelder->id,
            'match_score' => 74,
            'match_explanation' => [
                'matched_skills' => ['TIG', '6G', 'Stainless Steel', 'Blueprint Reading'],
                'experience' => '5 yrs (Req: 3+ yrs)',
                'verified_certs' => ['Valid Passport'],
            ],
            'missing_evidence' => ['6G Trade Test', 'CNIC Name Mismatch Review'],
            'status' => 'Matched',
            'recruiter_decision_reason' => null,
            'decided_by' => null,
            'decided_at' => null,
        ]);

        $app5 = Application::create([
            'candidate_id' => $candidates[3]->id,
            'demand_id' => $demandWelder->id,
            'match_score' => 79,
            'match_explanation' => [
                'matched_skills' => ['TIG', 'Carbon Steel'],
                'experience' => '3 yrs (Req: 3+ yrs)',
                'verified_certs' => ['6G Trade Test', 'Valid Passport', 'Police Clearance'],
            ],
            'missing_evidence' => ['Stainless Steel / 6G Pipe Experience'],
            'status' => 'Interview Scheduled',
            'recruiter_decision_reason' => 'Approved for trade test evaluation.',
            'decided_by' => 'Tariq Mehmood (Recruiter)',
            'decided_at' => now()->subDays(1),
        ]);

        $appCrane = Application::create([
            'candidate_id' => $candidates[4]->id,
            'demand_id' => $demandCrane->id,
            'match_score' => 95,
            'match_explanation' => [
                'matched_skills' => ['Mobile Crane', 'Rigging', 'Load Chart', 'Safety Signals'],
                'experience' => '7 yrs (Req: 4+ yrs)',
                'verified_certs' => ['HTV / Crane Licence', 'Valid Passport'],
            ],
            'missing_evidence' => [],
            'status' => 'Medical',
            'recruiter_decision_reason' => 'Selected by Emirates Heavy Civil panel.',
            'decided_by' => 'Tariq Mehmood (Recruiter)',
            'decided_at' => now()->subDays(6),
        ]);

        $delegation = Delegation::create([
            'title' => 'Al-Jubail TIG Welder Trade Test & Interview Delegation',
            'demand_id' => $demandWelder->id,
            'trade' => 'TIG Welder — Saudi Arabia',
            'target_vacancies' => 100,
            'invitation_target' => 200,
            'interview_capacity' => 60,
            'venue' => 'Foreign Recruit Office & Trade Center, Rawalpindi',
            'event_date' => '2026-12-07 09:00:00',
            'timezone' => 'Asia/Karachi',
            'slot_duration_min' => 20,
            'confirmation_cutoff' => '2026-12-06 18:00:00',
            'status' => 'Approved',
            'employer_panel' => ['Eng. Tariq Al-Qahtani (Lead)', 'Weld Inspector Khalid'],
        ]);

        Invitation::create([
            'delegation_id' => $delegation->id,
            'candidate_id' => $candidates[5]->id,
            'application_id' => $app2->id,
            'qr_token' => 'FR-QR-8841-1046',
            'slot_time' => '09:00 AM',
            'rsvp_status' => 'Confirmed',
            'attendance_status' => 'Checked In',
            'trade_test_score' => 92,
            'trade_test_notes' => 'Clean 6G TIG root & hot pass. Approved by employer panel.',
            'assessment_outcome' => 'Selected',
            'channel' => 'WhatsApp',
            'delivered_at' => now()->subDays(1),
        ]);

        Invitation::create([
            'delegation_id' => $delegation->id,
            'candidate_id' => $candidates[3]->id,
            'application_id' => $app5->id,
            'qr_token' => 'FR-QR-8841-1044',
            'slot_time' => '09:20 AM',
            'rsvp_status' => 'Confirmed',
            'attendance_status' => 'Pending',
            'trade_test_score' => null,
            'trade_test_notes' => null,
            'assessment_outcome' => 'Pending',
            'channel' => 'WhatsApp',
            'delivered_at' => now()->subHours(12),
        ]);

        ProcessingCase::create([
            'application_id' => $app1->id,
            'candidate_id' => $candidates[0]->id,
            'demand_id' => $demandWelder->id,
            'offer_status' => 'Accepted',
            'offer_salary' => '3,200 SAR',
            'offer_accepted_at' => now()->subDays(3),
            'medical_clinic' => 'GAMCA Approved Center Rawalpindi',
            'medical_status' => 'Fit',
            'medical_expiry' => now()->addMonths(3),
            'medical_ref' => 'GAMCA-RWP-77210',
            'visa_status' => 'Issued',
            'visa_ref' => 'KSA-V-9910421',
            'protector_status' => 'Pending',
            'protector_ref' => 'BEOE-PROT-2026-441',
            'ticket_ref' => null,
            'departure_date' => now()->addDays(9),
            'follow_up_notes' => 'Protectorate of Emigrants briefing scheduled for tomorrow.',
        ]);

        ProcessingCase::create([
            'application_id' => $appCrane->id,
            'candidate_id' => $candidates[4]->id,
            'demand_id' => $demandCrane->id,
            'offer_status' => 'Accepted',
            'offer_salary' => '3,600 AED',
            'offer_accepted_at' => now()->subDays(5),
            'medical_clinic' => 'Al-Shifa Authorized Medical',
            'medical_status' => 'Scheduled',
            'medical_expiry' => null,
            'medical_ref' => 'MED-APT-4490',
            'visa_status' => 'Not Started',
            'protector_status' => 'Not Started',
            'follow_up_notes' => 'Awaiting GAMCA fitness report before UAE e-visa submission.',
        ]);

        FinanceTransaction::create([
            'candidate_id' => $candidates[0]->id,
            'demand_id' => $demandWelder->id,
            'type' => 'Receipt',
            'category' => 'Authorized Protector & Processing Fee',
            'description' => 'Official BEOE Protector & OEP Welfare Fee (Schedule A)',
            'amount_pkr' => 24500.00,
            'currency' => 'PKR',
            'status' => 'Paid',
            'reference_no' => 'RCPT-2026-0091',
            'approved_by' => 'Asadullah Khan (Finance Officer)',
        ]);

        FinanceTransaction::create([
            'candidate_id' => null,
            'demand_id' => null,
            'type' => 'API Spend',
            'category' => 'NADRA Sandbox / Verification Allowance',
            'description' => 'Monthly identity verification checks (300 checks @ PKR 35 placeholder)',
            'amount_pkr' => 10500.00,
            'currency' => 'PKR',
            'status' => 'Approved',
            'reference_no' => 'API-NADRA-2026-12',
            'approved_by' => 'System Budget Guard',
        ]);

        FinanceTransaction::create([
            'candidate_id' => null,
            'demand_id' => null,
            'type' => 'API Spend',
            'category' => 'Meta WhatsApp Cloud API (Utility)',
            'description' => '1,000 utility/OTP/RSVP messages @ PKR 4.20 (USD 0.015)',
            'amount_pkr' => 4200.00,
            'currency' => 'PKR',
            'status' => 'Approved',
            'reference_no' => 'API-META-2026-12',
            'approved_by' => 'System Budget Guard',
        ]);

        FinanceTransaction::create([
            'candidate_id' => null,
            'demand_id' => null,
            'type' => 'API Spend',
            'category' => 'AI CV Parsing & Extraction',
            'description' => '1,000 candidate CVs structured @ PKR 3.00 allowance',
            'amount_pkr' => 3000.00,
            'currency' => 'PKR',
            'status' => 'Approved',
            'reference_no' => 'API-AI-2026-12',
            'approved_by' => 'System Budget Guard',
        ]);

        $rules = [
            [
                'name' => 'Auto-Queue OCR & Missing Field Check',
                'trigger_event' => 'Application submitted + required data present',
                'condition_summary' => 'File passes malware/type check & size <= 10MB',
                'action_summary' => 'Queue local OCR (PaddleOCR/Tesseract), acknowledge receipt, flag low confidence',
                'is_active' => true,
                'version' => 'v1.4',
                'last_run_at' => now()->subMinutes(18),
                'runs_count' => 142,
            ],
            [
                'name' => 'Consent-Gated NADRA Verification',
                'trigger_event' => 'Identity stage + valid consent + authorized adapter',
                'condition_summary' => 'Candidate signed v2.1 consent & NADRA adapter enabled',
                'action_summary' => 'Queue Verisys check, store provider ref; route mismatches to manual review',
                'is_active' => true,
                'version' => 'v1.2',
                'last_run_at' => now()->subHours(1),
                'runs_count' => 89,
            ],
            [
                'name' => 'Approved Demand Talent Match Proposal',
                'trigger_event' => 'Approved active demand created or updated',
                'condition_summary' => 'BEOE permission valid & not expired',
                'action_summary' => 'Search talent pool, rank by job criteria, await recruiter shortlist approval',
                'is_active' => true,
                'version' => 'v2.0',
                'last_run_at' => now()->subHours(2),
                'runs_count' => 19,
            ],
            [
                'name' => 'Waitlist Slot Auto-Replenish',
                'trigger_event' => 'Candidate declined / slot released before cutoff',
                'condition_summary' => 'Delegation active & approved waitlist non-empty',
                'action_summary' => 'Invite next waitlisted candidate via opted-in WhatsApp without overbooking',
                'is_active' => true,
                'version' => 'v1.1',
                'last_run_at' => now()->subHours(6),
                'runs_count' => 11,
            ],
            [
                'name' => 'Passport & Medical Expiry Escalation',
                'trigger_event' => 'Passport expires < 180 days OR processing task overdue',
                'condition_summary' => 'Active application in Offer/Medical/Visa stage',
                'action_summary' => 'Notify candidate & Document Officer; create escalated SLA task',
                'is_active' => false,
                'version' => 'v1.0',
                'last_run_at' => now()->subDays(2),
                'runs_count' => 7,
            ],
        ];
        foreach ($rules as $r) {
            WorkflowRule::create($r);
        }

        OutboxMessage::create([
            'event_id' => 'EVT-WA-2026-9001',
            'channel' => 'WhatsApp',
            'category' => 'utility',
            'recipient_masked' => '+92 301 ****289',
            'template_name' => 'interview_invite_qr_ur',
            'payload_summary' => 'Delegation invite & QR pass FR-QR-8841-1046 (07 Dec, Rawalpindi)',
            'status' => 'Delivered',
            'cost_pkr' => 4.20,
            'provider_ref' => 'wamid.HBgMOTEzMDE...',
        ]);
        OutboxMessage::create([
            'event_id' => 'EVT-WA-2026-9002',
            'channel' => 'WhatsApp',
            'category' => 'utility',
            'recipient_masked' => '+92 345 ****118',
            'template_name' => 'interview_invite_qr_en',
            'payload_summary' => 'Delegation invite & QR pass FR-QR-8841-1044 (07 Dec, Rawalpindi)',
            'status' => 'Delivered',
            'cost_pkr' => 4.20,
            'provider_ref' => 'wamid.HBgMOTEzNDU...',
        ]);
        OutboxMessage::create([
            'event_id' => 'EVT-SES-2026-4410',
            'channel' => 'Email',
            'category' => 'ses',
            'recipient_masked' => 'usman.t***@example.pk',
            'template_name' => 'protector_checklist_ready',
            'payload_summary' => 'Protectorate of Emigrants checklist & departure schedule (no CNIC attached)',
            'status' => 'Delivered',
            'cost_pkr' => 0.03,
            'provider_ref' => 'ses-msg-010203',
        ]);

        AuditEvent::create([
            'actor_name' => 'Tariq Mehmood',
            'actor_role' => 'Recruiter',
            'action' => 'APPROVE_SHORTLIST',
            'entity_type' => 'Application',
            'entity_id' => 'APP-'.$app2->id,
            'old_state' => 'Matched',
            'new_state' => 'Interview Scheduled',
            'reason' => 'Senior 6G welder approved for Rawalpindi delegation.',
        ]);
        AuditEvent::create([
            'actor_name' => 'Zainab Raza',
            'actor_role' => 'Document Officer',
            'action' => 'FLAG_DOCUMENT_MISMATCH',
            'entity_type' => 'CandidateDocument',
            'entity_id' => 'CAND-1043-CNIC',
            'old_state' => 'OCR extracted',
            'new_state' => 'Needs correction',
            'reason' => 'Father name spelling mismatch between CNIC OCR and form entry.',
        ]);
        AuditEvent::create([
            'actor_name' => 'NADRA Sandbox Adapter',
            'actor_role' => 'Provider Adapter',
            'action' => 'IDENTITY_VERIFIED',
            'entity_type' => 'Candidate',
            'entity_id' => 'FR-CND-1041',
            'old_state' => 'Pending',
            'new_state' => 'Officially verified',
            'reason' => 'Consent v2.1-2026 confirmed; ref NADRA-SBX-992104.',
        ]);

        ClientCvSubmission::create([
            'reference_code' => 'CV-2026-4102',
            'full_name' => 'Salman Haider',
            'phone' => '+92 302 5541920',
            'email' => 'salman.haider@example.pk',
            'preferred_trade' => 'TIG Welder',
            'experience_years' => 5,
            'city' => 'Rawalpindi',
            'cv_summary' => '5 years Aramco & SABIC shutdown 6G TIG welding experience. Ready for immediate mobilization.',
            'file_name' => 'Salman_Haider_TIG_CV.pdf',
            'file_path' => 'client_cvs/seeded_salman.pdf',
            'file_size_kb' => 420,
            'mime_type' => 'application/pdf',
            'status' => 'Submitted to Admin',
        ]);

        ClientCvSubmission::create([
            'reference_code' => 'CV-2026-4101',
            'full_name' => 'Waqas Ahmed',
            'phone' => '+92 331 8892014',
            'email' => 'waqas.ahmed@example.pk',
            'preferred_trade' => 'Heavy Equipment Operator',
            'experience_years' => 6,
            'city' => 'Lahore',
            'cv_summary' => '6 years Dubai RTA & Abu Dhabi mobile crane operator (80T-100T).',
            'file_name' => 'Waqas_Crane_CV.pdf',
            'file_path' => 'client_cvs/seeded_waqas.pdf',
            'file_size_kb' => 385,
            'mime_type' => 'application/pdf',
            'status' => 'Contacted',
            'contact_channel' => 'WhatsApp',
            'contact_message' => 'Assalam-o-Alaikum Waqas, we received your CV for UAE Crane Operator. Please attend Rawalpindi office on Monday 10 AM.',
            'contacted_by' => 'Super Admin (Foreign Recruit)',
            'contacted_at' => now()->subHours(3),
        ]);

        $demoUsers = [
            [
                'name' => 'Zafar Iqbal (Director)',
                'email' => 'admin@foreignrecruit.com',
                'role' => 'Super Admin',
                'title' => 'OEP Control Center Admin',
            ],
            [
                'name' => 'Tariq Mehmood',
                'email' => 'recruiter@foreignrecruit.com',
                'role' => 'Recruiter',
                'title' => 'Senior Recruitment Officer',
            ],
            [
                'name' => 'Eng. Tariq Al-Qahtani',
                'email' => 'employer@aljubail.example',
                'role' => 'Employer',
                'title' => 'Al-Jubail Petrochemical Panel',
                'employer_id' => $alJubail->id,
                'employer_verified_at' => now(),
            ],
            [
                'name' => 'Salman Haider',
                'email' => 'client@example.pk',
                'role' => 'Candidate',
                'title' => 'Client / Candidate Applicant',
            ],
            [
                'name' => 'Asadullah Khan',
                'email' => 'finance@foreignrecruit.pk',
                'role' => 'Finance Officer',
                'title' => 'Finance & Ledger Officer',
            ],
            [
                'name' => 'Hina Qureshi',
                'email' => 'verifier@foreignrecruit.pk',
                'role' => 'Document Verifier',
                'title' => 'Document & NADRA Verifier',
            ],
            [
                'name' => 'Nadia Siddiqui',
                'email' => 'systemadmin@foreignrecruit.pk',
                'role' => 'Administrator',
                'title' => 'Operations Administrator',
            ],
        ];

        foreach ($demoUsers as $u) {
            $createdUser = User::create([
                ...$u,
                'password' => Hash::make('demo1234'),
            ]);
            $createdUser->syncRoles([$u['role']]);

            if ($u['email'] === 'client@example.pk') {
                Candidate::where('email', 'client@example.pk')->update([
                    'user_id' => $createdUser->id,
                    'account_contact_verified_at' => now(),
                    'account_ownership_verified_at' => now(),
                    'ownership_verified_by' => 1,
                ]);
                ClientCvSubmission::where('reference_code', 'CV-2026-4102')->update([
                    'user_id' => $createdUser->id,
                    'account_ownership_verified_at' => now(),
                ]);
            }
        }
    }
}
