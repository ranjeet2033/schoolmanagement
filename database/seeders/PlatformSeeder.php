<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PlatformSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('plans')->exists()) {
            return;
        }

        $now = now();

        // 1. Plans
        $trialId = DB::table('plans')->insertGetId([
            'name' => 'Trial Plan',
            'slug' => 'trial',
            'price' => 0,
            'billing_cycle' => 'Monthly',
            'student_limit' => 100,
            'storage_limit_mb' => 512,
            'features' => json_encode(['Core Academics', 'Attendance', 'Basic Reports']),
            'badge_color' => 'cyan',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $basicId = DB::table('plans')->insertGetId([
            'name' => 'Basic Plan',
            'slug' => 'basic',
            'price' => 2500,
            'billing_cycle' => 'Yearly',
            'student_limit' => 500,
            'storage_limit_mb' => 2048,
            'features' => json_encode(['Core Academics', 'Fees & Billing', 'Library', 'Parent Portal']),
            'badge_color' => 'blue',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $growthId = DB::table('plans')->insertGetId([
            'name' => 'Growth Plan',
            'slug' => 'growth',
            'price' => 5000,
            'billing_cycle' => 'Yearly',
            'student_limit' => 2500,
            'storage_limit_mb' => 10240,
            'features' => json_encode(['All Basic Features', 'Transport GPS', 'SMS Notifications', 'Online Exams']),
            'badge_color' => 'teal',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $enterpriseId = DB::table('plans')->insertGetId([
            'name' => 'Enterprise Plan',
            'slug' => 'enterprise',
            'price' => 50000,
            'billing_cycle' => 'Yearly',
            'student_limit' => 15000,
            'storage_limit_mb' => 51200,
            'features' => json_encode(['Unlimited Branches', 'Custom Domain & White-Label', 'Mobile App Branding', 'Priority Support', 'Off-site Backups']),
            'badge_color' => 'cyan',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // 2. Plan Add-ons
        DB::table('plan_addons')->insert([
            ['name' => 'SMS Notification Pack (10,000)', 'category' => 'Communications', 'description' => 'Bulk transactional & alert SMS credits.', 'price' => 1200, 'billing_cycle' => 'One-time', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'White-Label Mobile App', 'category' => 'Branding', 'description' => 'Dedicated Android & iOS app with school branding.', 'price' => 4500, 'billing_cycle' => 'Yearly', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Extra Cloud Storage (50 GB)', 'category' => 'Infrastructure', 'description' => 'Additional Cloudflare R2 / Backblaze B2 document storage.', 'price' => 999, 'billing_cycle' => 'Monthly', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'AI Analytics & Face Attendance', 'category' => 'AI & Automation', 'description' => 'Predictive fee/attendance insights and face vector recognition.', 'price' => 2999, 'billing_cycle' => 'Monthly', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        // 3. Schools
        $schoolsData = [
            ['name' => 'YUG INTERNATIONAL SCHOOL', 'city' => 'RAIPUR, CHHATTISGARH', 'email' => 'contact@projectworlds.com', 'status' => 'Active', 'plan_id' => $enterpriseId, 'subdomain' => 'yug', 'subscription_ends_at' => now()->addDays(79)->toDateString(), 'created_at' => now()->subMonths(9)],
            ['name' => 'SRI VANI HIGH SCHOOL', 'city' => 'Hyderabad', 'email' => 'rahulkumarjha523166@gmail.com', 'status' => 'Active', 'plan_id' => $trialId, 'subdomain' => 'srivani', 'subscription_ends_at' => now()->addDays(180)->toDateString(), 'created_at' => now()->subMonths(2)],
            ['name' => 'MONTESSORI SCHOOL & Jr. COLLEGE', 'city' => 'Tanuku', 'email' => 'admin@montessoritanuku.com', 'status' => 'Active', 'plan_id' => $basicId, 'subdomain' => 'montessori', 'subscription_ends_at' => now()->addDays(240)->toDateString(), 'created_at' => now()->subMonths(4)],
            ['name' => 'TRINITY HIGH SCHOOL & JR. COLLEGE', 'city' => 'Bengaluru', 'email' => 'brajesh9130@gmail.com', 'status' => 'Active', 'plan_id' => $enterpriseId, 'subdomain' => 'trinity', 'subscription_ends_at' => now()->addDays(12)->toDateString(), 'created_at' => now()->subDays(1)],
            ['name' => 'DPS Ismailabad', 'city' => 'Ismailabad', 'email' => 'care@assettechnologies.in', 'status' => 'Active', 'plan_id' => $trialId, 'subdomain' => 'dpsi', 'subscription_ends_at' => now()->addDays(90)->toDateString(), 'created_at' => now()->subMonths(3)],
            ['name' => 'Saba Model School', 'city' => 'Lucknow', 'email' => 'afjalur.rahman@sabaschool.com', 'status' => 'Suspended', 'plan_id' => $trialId, 'subdomain' => 'saba', 'subscription_ends_at' => now()->subDays(15)->toDateString(), 'created_at' => now()->subMonths(3)],
            ['name' => 'Sunrise Academy', 'city' => 'Jaipur', 'email' => 'sunrise@example.com', 'status' => 'Inactive', 'plan_id' => $growthId, 'subdomain' => 'sunrise', 'subscription_ends_at' => now()->addDays(5)->toDateString(), 'created_at' => now()->subDays(2)],
        ];

        $schoolIds = [];
        foreach ($schoolsData as $s) {
            $schoolIds[] = DB::table('schools')->insertGetId(array_merge($s, [
                'feature_toggles' => json_encode(['auto_registration' => false, 'sms_notifications' => true, 'dual_otp' => true]),
                'module_overrides' => json_encode(['classes' => true, 'students' => true, 'staff' => true, 'attendance' => true, 'timetable' => true, 'exams' => true, 'results' => true, 'fees' => true, 'library' => true, 'transport' => true, 'notices' => true]),
                'branding' => json_encode(['use_defaults' => true, 'app_name' => $s['name'], 'primary' => '#0ea5e9', 'secondary' => '#6366f1', 'accent' => '#f59e0b', 'danger' => '#ef4444']),
                'updated_at' => $now,
            ]));
        }

        $yugId = $schoolIds[0];

        // Classes, Students, Staff, Fees, Attendance for Yug International School
        $class10 = DB::table('classes')->insertGetId(['school_id' => $yugId, 'name' => 'Class 10 - A', 'year' => '2026-27', 'created_at' => $now, 'updated_at' => $now]);
        $class9 = DB::table('classes')->insertGetId(['school_id' => $yugId, 'name' => 'Class 9 - B', 'year' => '2026-27', 'created_at' => $now, 'updated_at' => $now]);

        $studentIds = [];
        foreach ([
            ['Aarav Sharma', 'YUG-101', 'Rajesh Sharma', '9876543210', $class10],
            ['Ananya Verma', 'YUG-102', 'Suresh Verma', '9876543211', $class10],
            ['Rohan Patel', 'YUG-103', 'Mahesh Patel', '9876543212', $class9],
            ['Priya Nair', 'YUG-104', 'Kiran Nair', '9876543213', $class9],
        ] as [$sName, $adm, $guard, $phone, $cid]) {
            $studentIds[] = DB::table('students')->insertGetId([
                'school_id' => $yugId, 'class_id' => $cid, 'name' => $sName, 'admission' => $adm,
                'guardian' => $guard, 'phone' => $phone, 'status' => 'Enrolled',
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        DB::table('staff')->insert([
            ['school_id' => $yugId, 'name' => 'Amit Sharma', 'email' => 'amit@yugschool.com', 'position' => 'Teacher', 'created_at' => $now, 'updated_at' => $now],
            ['school_id' => $yugId, 'name' => 'Rakesh Kumar', 'email' => 'rakesh@yugschool.com', 'position' => 'Accountant', 'created_at' => $now, 'updated_at' => $now],
            ['school_id' => $yugId, 'name' => 'Sunita Rao', 'email' => 'sunita@yugschool.com', 'position' => 'Administrator', 'created_at' => $now, 'updated_at' => $now],
        ]);

        foreach ($studentIds as $idx => $sid) {
            DB::table('fees')->insert([
                'school_id' => $yugId, 'student_id' => $sid, 'name' => 'Annual Tuition Fee',
                'amount' => 25000, 'day' => now()->addDays(15)->toDateString(),
                'status' => $idx < 2 ? 'Paid' : 'Pending', 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('attendance')->insert([
                'school_id' => $yugId, 'student_id' => $sid, 'day' => today('Asia/Kolkata')->toDateString(),
                'status' => $idx === 3 ? 'Absent' : 'Present', 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        DB::table('exams')->insert([
            'school_id' => $yugId, 'class_id' => $class10, 'name' => 'Mathematics Mid-Term',
            'day' => now()->addDays(7)->toDateString(), 'maximum' => 100, 'created_at' => $now, 'updated_at' => $now,
        ]);

        DB::table('notices')->insert([
            'school_id' => $yugId, 'name' => 'Winter Break Schedule',
            'body' => 'School will remain closed for winter vacation from Dec 25 to Jan 2.',
            'day' => now()->toDateString(), 'created_at' => $now, 'updated_at' => $now,
        ]);

        // Invoices
        DB::table('invoices')->insert([
            ['school_id' => $yugId, 'plan_id' => $enterpriseId, 'invoice_number' => 'INV-2026-001', 'description' => 'Enterprise Plan — Annual Renewal', 'amount' => 50000, 'tax_amount' => 0, 'total_amount' => 50000, 'status' => 'Paid', 'issued_at' => now()->subMonths(1)->toDateString(), 'due_at' => now()->subDays(15)->toDateString(), 'paid_at' => now()->subDays(14), 'payment_method' => 'Bank Transfer', 'created_at' => $now, 'updated_at' => $now],
            ['school_id' => $yugId, 'plan_id' => $growthId, 'invoice_number' => 'INV-2026-002', 'description' => 'Enterprise Plan — Add-on Storage', 'amount' => 5000, 'tax_amount' => 0, 'total_amount' => 5000, 'status' => 'Pending', 'issued_at' => now()->subDays(3)->toDateString(), 'due_at' => now()->addDays(12)->toDateString(), 'paid_at' => null, 'payment_method' => null, 'created_at' => $now, 'updated_at' => $now],
            ['school_id' => $schoolIds[2], 'plan_id' => $basicId, 'invoice_number' => 'INV-2026-003', 'description' => 'Basic Plan Subscription', 'amount' => 2500, 'tax_amount' => 0, 'total_amount' => 2500, 'status' => 'Pending', 'issued_at' => now()->subDays(10)->toDateString(), 'due_at' => now()->addDays(5)->toDateString(), 'paid_at' => null, 'payment_method' => null, 'created_at' => $now, 'updated_at' => $now],
            ['school_id' => $schoolIds[3], 'plan_id' => $enterpriseId, 'invoice_number' => 'INV-2026-004', 'description' => 'Enterprise Plan — Trinity High', 'amount' => 50000, 'tax_amount' => 0, 'total_amount' => 50000, 'status' => 'Paid', 'issued_at' => now()->subMonths(2)->toDateString(), 'due_at' => now()->subMonths(2)->addDays(10)->toDateString(), 'paid_at' => now()->subMonths(2)->addDays(5), 'payment_method' => 'UPI / Razorpay', 'created_at' => $now, 'updated_at' => $now],
        ]);

        // Support Tickets
        DB::table('support_tickets')->insert([
            ['school_id' => $yugId, 'subject' => 'Custom domain SSL verification', 'message' => 'Please verify our CNAME record for erp.yugschool.edu.in.', 'priority' => 'High', 'status' => 'Open', 'assigned_to' => 'Super Admin', 'created_at' => $now, 'updated_at' => $now],
            ['school_id' => $schoolIds[1], 'subject' => 'Bulk student CSV import help', 'message' => 'We have 400 students to import into Class 1-10.', 'priority' => 'Medium', 'status' => 'In Progress', 'assigned_to' => 'Support Team', 'created_at' => $now, 'updated_at' => $now],
        ]);

        // Comms Transactions
        DB::table('comms_transactions')->insert([
            ['school_id' => $yugId, 'channel' => 'SMS', 'type' => 'Credit', 'amount' => 1200, 'credits' => 10000, 'description' => 'Purchased 10,000 SMS pack', 'created_at' => $now],
            ['school_id' => $yugId, 'channel' => 'WhatsApp', 'type' => 'Debit', 'amount' => 150, 'credits' => -500, 'description' => 'Fee reminder broadcast', 'created_at' => $now],
        ]);

        // Platform Settings
        foreach ([
            ['platform_name', 'Multi School ERP', 'general'],
            ['platform_version', '3.8.0', 'general'],
            ['support_email', 'support@multischoolerp.com', 'general'],
            ['default_currency', 'INR (₹)', 'billing'],
            ['tax_mode', 'No Tax', 'billing'],
            ['sms_gateway', 'MSG91', 'comms'],
            ['payment_gateway', 'Razorpay', 'billing'],
            ['backup_storage', 'Local + Cloudflare R2', 'server'],
        ] as [$k, $v, $g]) {
            DB::table('platform_settings')->updateOrInsert(['key' => $k], ['value' => $v, 'group' => $g, 'updated_at' => $now]);
        }

        // Activity
        DB::table('erp_activity')->insert([
            ['actor' => 'Super Admin', 'event' => 'User Logged In', 'created_at' => $now],
            ['actor' => 'Amit Sharma (Teacher)', 'event' => 'User Logged In', 'created_at' => $now->copy()->subMinutes(5)],
            ['actor' => 'Rakesh Kumar (Accountant)', 'event' => 'Fee Receipt Generated', 'created_at' => $now->copy()->subMinutes(12)],
        ]);
    }
}
