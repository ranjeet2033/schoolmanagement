<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(bool $withDemoUsers = false): void
    {
        $now = now();

        $permissions = [
            // Platform
            ['platform.schools', 'Manage Schools', 'Platform'],
            ['platform.plans', 'Manage Plans', 'Platform'],
            ['platform.addons', 'Manage Plan Add-ons', 'Platform'],
            ['platform.team', 'Manage Team', 'Platform'],
            ['platform.billing', 'Manage Platform Billing', 'Platform'],
            ['platform.templates', 'Manage Templates', 'Platform'],
            ['platform.settings', 'Manage Platform Settings', 'Platform'],
            ['platform.comms', 'Manage Comms Wallet', 'Platform'],
            ['platform.api-docs', 'View API Docs', 'Platform'],
            ['platform.tickets', 'Manage Support Tickets', 'Platform'],
            // Reports
            ['reports.view', 'View Reports Overview', 'Reports'],
            ['reports.login-logs', 'View Login Logs', 'Reports'],
            ['reports.login-logs.clear', 'Clear Login Logs', 'Reports'],
            ['reports.schools-usage', 'View Schools Usage', 'Reports'],
            ['reports.fee-collections', 'View Fee Collections', 'Reports'],
            ['reports.income-expense', 'View Income & Expense', 'Reports'],
            ['reports.attendance-trends', 'View Attendance Trends', 'Reports'],
            ['reports.engagement-audit', 'View Engagement Audit', 'Reports'],
            ['reports.communications', 'View Communications Report', 'Reports'],
            // Academics
            ['module.classes', 'Access Classes', 'Academics'],
            ['module.students', 'Access Students', 'Academics'],
            ['module.staff', 'Access Staff', 'Academics'],
            ['module.attendance', 'Access Attendance', 'Academics'],
            ['module.timetable', 'Access Timetable', 'Academics'],
            ['module.exams', 'Access Offline Exams', 'Academics'],
            ['module.results', 'Access Results', 'Academics'],
            ['module.homework', 'Access Homework', 'Academics'],
            ['module.lesson_plans', 'Access Lesson Planner', 'Academics'],
            ['module.study_materials', 'Access Study Center', 'Academics'],
            ['module.health_records', 'Access Health Records', 'Academics'],
            ['module.ptm_meetings', 'Access PTM Meetings', 'Academics'],
            ['module.chat_messages', 'Access Student-Teacher Chat', 'Academics'],
            ['module.online_exams', 'Access Online Exams (CBT)', 'Academics'],
            ['module.competencies', 'Access CBC & Assessments', 'Academics'],
            ['module.osm_evaluations', 'Access Digital Evaluation (OSM)', 'Academics'],
            ['module.online_courses', 'Access Online Courses (LMS)', 'Academics'],
            ['module.live_classes', 'Access Live Classes', 'Academics'],
            // Operations & Facilities
            ['module.fees', 'Access Fees', 'Operations'],
            ['module.library', 'Access Library', 'Operations'],
            ['module.transport', 'Access Transport', 'Operations'],
            ['module.notices', 'Access Notices', 'Operations'],
            ['module.leads', 'Access Lead Management', 'Operations'],
            ['module.surveys', 'Access Surveys & Feedback', 'Operations'],
            ['module.accounts_ledger', 'Access Accounts & Finance', 'Operations'],
            ['module.payrolls', 'Access Staff Payroll', 'Operations'],
            ['module.late_fine_rules', 'Access Late Fine Rules', 'Operations'],
            ['module.hostels', 'Access Hostel', 'Operations'],
            ['module.inventory_items', 'Access Inventory', 'Operations'],
            ['module.assets', 'Access Asset Management', 'Operations'],
            ['module.front_office', 'Access Front Office', 'Operations'],
            ['module.canteen_wallets', 'Access Canteen & Cashless', 'Operations'],
            ['module.labs', 'Access Lab Management', 'Operations'],
            ['module.rooms', 'Access Classrooms & Rooms', 'Operations'],
            ['module.alumni', 'Access Alumni & Reunions', 'Operations'],
            ['module.school_pages', 'Access Website & Compliance', 'Operations'],
            ['module.biometric_devices', 'Access Biometric & QR Devices', 'Operations'],
            ['module.cctv_cameras', 'Access CCTV Surveillance', 'Operations'],
            ['module.kb_articles', 'Access Knowledge Base & FAQ', 'Operations'],
            ['records.write', 'Create / Edit / Delete Records', 'Operations'],
        ];

        $permIds = [];
        foreach ($permissions as [$slug, $name, $group]) {
            DB::table('permissions')->updateOrInsert(
                ['slug' => $slug],
                ['name' => $name, 'group' => $group, 'created_at' => $now, 'updated_at' => $now]
            );
            $permIds[$slug] = DB::table('permissions')->where('slug', $slug)->value('id');
        }

        $schoolAdminPerms = array_values(array_filter(array_keys($permIds), fn ($s) => !str_starts_with($s, 'platform.') && !in_array($s, ['reports.login-logs', 'reports.login-logs.clear', 'reports.schools-usage', 'reports.engagement-audit', 'reports.communications'], true)));

        $roles = [
            'Super Admin' => [
                'slug' => 'super-admin',
                'scope' => 'platform',
                'description' => 'Platform Owner — All schools, billing, servers & full system control.',
                'perms' => array_keys($permIds),
            ],
            'School Admin' => [
                'slug' => 'school-admin',
                'scope' => 'school',
                'description' => 'One school, end to end — full academics, operations, fees, LMS, facilities & reports.',
                'perms' => $schoolAdminPerms,
            ],
            'Branch Admin' => [
                'slug' => 'branch-admin',
                'scope' => 'platform',
                'description' => 'Head office, many schools — multi-branch school oversight, billing & reports.',
                'perms' => array_merge(['platform.schools', 'platform.billing', 'platform.tickets', 'reports.schools-usage'], $schoolAdminPerms),
            ],
            'Teacher' => [
                'slug' => 'teacher',
                'scope' => 'school',
                'description' => 'Classes, students, attendance, homework, lesson plans, CBT exams, LMS & notices.',
                'perms' => [
                    'module.classes', 'module.students', 'module.attendance', 'module.timetable',
                    'module.exams', 'module.results', 'module.homework', 'module.lesson_plans',
                    'module.study_materials', 'module.ptm_meetings', 'module.chat_messages',
                    'module.online_exams', 'module.competencies', 'module.osm_evaluations',
                    'module.online_courses', 'module.live_classes', 'module.labs', 'module.rooms',
                    'module.notices', 'records.write',
                ],
            ],
            'Accountant' => [
                'slug' => 'accountant',
                'scope' => 'school',
                'description' => 'Fees, accounts ledger, staff payroll, late fine rules, canteen & financial reports.',
                'perms' => [
                    'module.fees', 'module.accounts_ledger', 'module.payrolls', 'module.late_fine_rules',
                    'module.canteen_wallets', 'module.inventory_items', 'module.assets',
                    'reports.view', 'reports.fee-collections', 'reports.income-expense', 'records.write',
                ],
            ],
            'Student / Parent' => [
                'slug' => 'student-parent',
                'scope' => 'school',
                'description' => 'Read-only portal for timetable, homework, study center, LMS, exams, results, fees, library & transport.',
                'perms' => [
                    'module.timetable', 'module.homework', 'module.study_materials', 'module.online_courses',
                    'module.live_classes', 'module.online_exams', 'module.exams', 'module.results',
                    'module.fees', 'module.library', 'module.transport', 'module.notices',
                    'module.chat_messages', 'module.kb_articles',
                ],
            ],
        ];

        DB::transaction(function () use ($roles, $permIds, $now) {
            foreach ($roles as $roleName => $cfg) {
                $existing = DB::table('roles')->where('slug', $cfg['slug'])->first();

                if ($existing) {
                    DB::table('roles')->where('id', $existing->id)->update([
                        'scope' => $cfg['scope'],
                        'description' => $cfg['description'],
                        'is_system' => true,
                        'updated_at' => $now,
                    ]);
                    continue;
                }

                $roleId = DB::table('roles')->insertGetId([
                    'name' => $roleName,
                    'slug' => $cfg['slug'],
                    'scope' => $cfg['scope'],
                    'description' => $cfg['description'],
                    'is_system' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                foreach (array_unique($cfg['perms']) as $pSlug) {
                    if (isset($permIds[$pSlug])) {
                        DB::table('role_permissions')->insert([
                            'role_id' => $roleId,
                            'permission_id' => $permIds[$pSlug],
                        ]);
                    }
                }
            }
        });

        if ($withDemoUsers || filter_var(env('SEED_DEMO_USERS', false), FILTER_VALIDATE_BOOLEAN)) {
            $this->seedDemoUsers();
        }
    }

    public function seedDemoUsers(): void
    {
        // Seed 6 Opt-In Demo Role User Accounts
        $firstSchoolId = DB::table('schools')->value('id');
        $demoUsers = [
            ['Super Admin', 'superadmin@example.com', 'Super Admin', null],
            ['School Admin', 'schooladmin@example.com', 'School Admin', $firstSchoolId],
            ['Branch Admin', 'branchadmin@example.com', 'Branch Admin', null],
            ['Amit Sharma (Teacher)', 'teacher@example.com', 'Teacher', $firstSchoolId],
            ['Rakesh Kumar (Accountant)', 'accountant@example.com', 'Accountant', $firstSchoolId],
            ['Aarav Sharma (Student)', 'student@example.com', 'Student / Parent', $firstSchoolId],
        ];

        foreach ($demoUsers as [$name, $email, $role, $schoolId]) {
            $roleId = DB::table('roles')->where('name', $role)->value('id');
            User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'role' => $role,
                    'role_id' => $roleId,
                    'school_id' => $schoolId,
                    'status' => 'Active',
                    'password' => Hash::make('Password@1234'),
                ]
            );
        }
    }
}
