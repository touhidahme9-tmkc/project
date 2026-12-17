<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Institutions
            ['name' => 'Manage Institutions', 'slug' => 'institutions.manage', 'module' => 'institutions'],
            ['name' => 'View Institution Settings', 'slug' => 'institutions.settings', 'module' => 'institutions'],
            // Users & Roles
            ['name' => 'Manage Users', 'slug' => 'users.manage', 'module' => 'users'],
            ['name' => 'Manage Roles & Permissions', 'slug' => 'roles.manage', 'module' => 'roles'],
            // Academics
            ['name' => 'Manage Academics', 'slug' => 'academics.manage', 'module' => 'academics'],
            // Question Bank
            ['name' => 'View Question Bank', 'slug' => 'questions.view', 'module' => 'questions'],
            ['name' => 'Create & Edit Questions', 'slug' => 'questions.manage', 'module' => 'questions'],
            ['name' => 'Approve Questions', 'slug' => 'questions.approve', 'module' => 'questions'],
            // Exams
            ['name' => 'View Examinations', 'slug' => 'exams.view', 'module' => 'exams'],
            ['name' => 'Manage Examinations', 'slug' => 'exams.manage', 'module' => 'exams'],
            ['name' => 'Publish Examinations', 'slug' => 'exams.publish', 'module' => 'exams'],
            ['name' => 'Attempt Examinations', 'slug' => 'exams.attempt', 'module' => 'exams'],
            // Monitoring
            ['name' => 'Monitor Live Examinations', 'slug' => 'monitoring.view', 'module' => 'monitoring'],
            ['name' => 'Perform Exam Interventions', 'slug' => 'monitoring.intervene', 'module' => 'monitoring'],
            // Evaluation & Results
            ['name' => 'Evaluate Answers', 'slug' => 'evaluations.grade', 'module' => 'evaluations'],
            ['name' => 'Manage & Publish Results', 'slug' => 'results.manage', 'module' => 'results'],
            ['name' => 'View Own Results', 'slug' => 'results.view_own', 'module' => 'results'],
            // Certificates & Reports
            ['name' => 'Manage Certificates', 'slug' => 'certificates.manage', 'module' => 'certificates'],
            ['name' => 'View Analytics & Reports', 'slug' => 'reports.view', 'module' => 'reports'],
            ['name' => 'View Audit Logs', 'slug' => 'audit.view', 'module' => 'audit'],
        ];

        $permIds = [];
        foreach ($permissions as $perm) {
            $p = Permission::updateOrCreate(['slug' => $perm['slug']], $perm);
            $permIds[$perm['slug']] = $p->id;
        }

        $rolesConfig = [
            'super_admin' => [
                'name' => 'Super Admin',
                'description' => 'Platform-wide administrator across all institutions',
                'permissions' => array_keys($permIds),
            ],
            'institution_admin' => [
                'name' => 'Institution Admin',
                'description' => 'Full control within assigned institution',
                'permissions' => [
                    'institutions.settings', 'users.manage', 'roles.manage', 'academics.manage',
                    'questions.view', 'questions.manage', 'questions.approve',
                    'exams.view', 'exams.manage', 'exams.publish',
                    'monitoring.view', 'monitoring.intervene',
                    'evaluations.grade', 'results.manage',
                    'certificates.manage', 'reports.view', 'audit.view',
                ],
            ],
            'examiner' => [
                'name' => 'Teacher / Examiner',
                'description' => 'Creates questions, prepares papers, evaluates descriptive answers',
                'permissions' => [
                    'questions.view', 'questions.manage',
                    'exams.view', 'exams.manage',
                    'evaluations.grade', 'reports.view',
                ],
            ],
            'invigilator' => [
                'name' => 'Invigilator',
                'description' => 'Monitors live sessions, reviews integrity incidents, performs interventions',
                'permissions' => [
                    'exams.view', 'monitoring.view', 'monitoring.intervene',
                ],
            ],
            'student' => [
                'name' => 'Student',
                'description' => 'Attempts assigned exams, views published results and certificates',
                'permissions' => [
                    'exams.attempt', 'results.view_own',
                ],
            ],
        ];

        foreach ($rolesConfig as $slug => $cfg) {
            $role = Role::updateOrCreate(
                ['institution_id' => null, 'slug' => $slug],
                [
                    'name' => $cfg['name'],
                    'description' => $cfg['description'],
                    'is_system' => true,
                ]
            );
            $syncIds = array_map(fn ($s) => $permIds[$s], $cfg['permissions']);
            $role->permissions()->sync($syncIds);
        }
    }
}
