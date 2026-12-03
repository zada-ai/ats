<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public const PERMISSIONS = [
        'dashboard.viewOwn',
        'dashboard.viewAny',

        'candidates.viewAny',
        'candidates.viewOwn',
        'candidates.create',
        'candidates.updateAny',
        'candidates.updateOwn',
        'candidates.nadraCheck',

        'documents.viewAny',
        'documents.viewOwn',
        'documents.uploadAny',
        'documents.uploadOwn',
        'documents.review',
        'documents.approve',
        'documents.downloadAny',
        'documents.downloadOwn',

        'clientCvs.viewAny',
        'clientCvs.viewOwn',
        'clientCvs.downloadAny',
        'clientCvs.downloadOwn',
        'clientCvs.contact',

        'employers.viewAny',
        'employers.viewOwn',
        'employers.create',
        'employers.updateAny',
        'employers.updateOwn',

        'demands.viewAny',
        'demands.viewOwn',
        'demands.create',
        'demands.updateAny',
        'demands.match',
        'demands.shortlist',

        'applications.viewAny',
        'applications.viewOwn',
        'applications.decide',

        'delegations.viewAny',
        'delegations.viewOwn',
        'delegations.create',
        'delegations.invite',
        'delegations.rsvpOwn',
        'delegations.checkin',
        'delegations.assess',

        'processing.viewAny',
        'processing.viewOwn',
        'processing.update',

        'finance.viewAny',
        'finance.create',
        'finance.reverse',

        'workflows.viewAny',
        'workflows.toggle',
        'outbox.viewAny',

        'audit.viewAny',
        'settings.manage',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $roleMap = [
            'Super Admin' => self::PERMISSIONS,
            'Administrator' => array_values(array_diff(self::PERMISSIONS, ['settings.manage'])),
            'Recruiter' => [
                'dashboard.viewAny',
                'candidates.viewAny', 'candidates.create', 'candidates.updateAny',
                'documents.viewAny', 'documents.uploadAny', 'documents.downloadAny',
                'clientCvs.viewAny', 'clientCvs.downloadAny', 'clientCvs.contact',
                'employers.viewAny',
                'demands.viewAny', 'demands.create', 'demands.updateAny', 'demands.match', 'demands.shortlist',
                'applications.viewAny', 'applications.decide',
                'delegations.viewAny', 'delegations.create', 'delegations.invite', 'delegations.checkin',
                'processing.viewAny', 'processing.update',
                'workflows.viewAny', 'outbox.viewAny',
            ],
            'Employer' => [
                'dashboard.viewOwn',
                'candidates.viewAny', // strictly scoped in CandidatePolicy & query to shortlisted/invited on own demands
                'employers.viewOwn', 'employers.updateOwn',
                'demands.viewOwn', 'demands.create',
                'applications.viewOwn', 'applications.decide',
                'delegations.viewOwn', 'delegations.assess',
                'processing.viewOwn',
            ],
            'Candidate' => [
                'dashboard.viewOwn',
                'candidates.viewOwn', 'candidates.create', 'candidates.updateOwn',
                'documents.viewOwn', 'documents.uploadOwn', 'documents.downloadOwn',
                'clientCvs.viewOwn', 'clientCvs.downloadOwn',
                'applications.viewOwn',
                'delegations.viewOwn', 'delegations.rsvpOwn',
                'processing.viewOwn',
            ],
            'Finance Officer' => [
                'dashboard.viewOwn',
                'processing.viewAny',
                'finance.viewAny', 'finance.create', 'finance.reverse',
            ],
            'Document Verifier' => [
                'dashboard.viewOwn',
                'candidates.viewAny', 'candidates.nadraCheck',
                'documents.viewAny', 'documents.review', 'documents.approve', 'documents.downloadAny',
                'clientCvs.viewAny', 'clientCvs.downloadAny',
                'processing.viewAny', 'processing.update',
            ],
        ];

        foreach ($roleMap as $roleName => $perms) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions($perms);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
