<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EnhancePlatformSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // Update existing plans with monthly/yearly/trial/public/model fields
        $plansMap = [
            'trial' => ['billing_model' => 'Flat', 'monthly_price' => 0, 'yearly_price' => 0, 'trial_days' => 30, 'is_trial' => true, 'is_public' => true, 'student_limit' => 10000, 'storage_limit_mb' => 1024],
            'basic' => ['billing_model' => 'Flat', 'monthly_price' => 10000, 'yearly_price' => 100000, 'trial_days' => 0, 'is_trial' => false, 'is_public' => false, 'student_limit' => 5000, 'storage_limit_mb' => 1024],
            'growth' => ['billing_model' => 'Flat', 'monthly_price' => 1000, 'yearly_price' => 10000, 'trial_days' => 0, 'is_trial' => false, 'is_public' => true, 'student_limit' => 5000, 'storage_limit_mb' => 3072],
            'enterprise' => ['billing_model' => 'Flat', 'monthly_price' => 5000, 'yearly_price' => 50000, 'trial_days' => 0, 'is_trial' => false, 'is_public' => true, 'is_popular' => true, 'student_limit' => 15000, 'storage_limit_mb' => 5120],
        ];
        foreach ($plansMap as $slug => $vals) {
            DB::table('plans')->where('slug', $slug)->update($vals);
        }

        // Update existing plan_addons with monthly/yearly/grants_module
        foreach (DB::table('plan_addons')->get() as $addon) {
            $grants = match (true) {
                str_contains($addon->name, 'SMS') => null,
                str_contains($addon->name, 'Storage') => null,
                str_contains($addon->name, 'Mobile') => 'mobile_app',
                str_contains($addon->name, 'AI') => 'ai_analytics',
                default => null,
            };
            DB::table('plan_addons')->where('id', $addon->id)->update([
                'grants_module' => $grants,
                'monthly_price' => $addon->price,
                'yearly_price' => $addon->price * 10,
            ]);
        }

        // Seed ready_templates
        if (!DB::table('ready_templates')->exists()) {
            $templates = [
                ['Course Certificate — Kids', 'Course Certificate', '#f59e0b', true, 'Playful bordered award for junior grades'],
                ['Course Certificate — Modern', 'Course Certificate', '#0f766e', true, 'Clean emerald sidebar certificate of completion'],
                ['Course Certificate — Classic', 'Course Certificate', '#92400e', true, 'Traditional gold-bordered academic certificate'],
                ['CBSE Term-Wise Report Card', 'Marksheet', '#dc2626', true, 'Official CBSE term-wise evaluation marksheet'],
                ['Primary Progress Report', 'Marksheet', '#0284c7', true, 'Colorful primary wing progress report card'],
                ['Modern Analytics Report Card', 'Marksheet', '#4f46e5', true, 'Modern chart-ready student performance card'],
                ['Merit Certificate', 'Certificate', '#ca8a04', true, 'Certificate of Merit for academic excellence'],
                ['Character & Conduct Certificate', 'Character Certificate', '#059669', true, 'Official student character & conduct testimonial'],
                ['Holistic Progress Card', 'Interactive', '#0d9488', true, 'NEP 360-degree holistic progress card'],
                ['Classic Admit Card', 'Admit Card', '#334155', true, 'Standard examination hall ticket with photo'],
                ['Board Style Admit Card', 'Admit Card', '#1d4ed8', true, 'Board examination style hall ticket'],
                ['Confetti Cream (Birthday)', 'Birthday Card', '#db2777', true, 'Automated student birthday greeting card'],
                ['Bonafide Student Certificate', 'Bonafide', '#0ea5e9', true, 'Standard bonafide verification letter'],
                ['Transfer Certificate (TC)', 'Transfer Certificate', '#6366f1', true, 'Official school leaving / transfer certificate'],
                ['Student Smart ID Card', 'Id Card', '#0891b2', true, 'Vertical QR-enabled student ID card'],
                ['Staff ID Card', 'Staff Id Card', '#7c3aed', true, 'Employee smart ID badge with barcode'],
                ['Standard Fee Receipt', 'Fee Receipt', '#16a34a', true, 'Thermal & A4 dual fee payment receipt'],
            ];
            foreach ($templates as [$title, $cat, $color, $locked, $desc]) {
                DB::table('ready_templates')->insert([
                    'title' => $title, 'category' => $cat, 'accent_color' => $color,
                    'is_locked' => $locked, 'preview_text' => $desc,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        // Seed login_logs
        if (!DB::table('login_logs')->exists()) {
            $yugId = DB::table('schools')->where('name', 'like', '%YUG%')->value('id');
            DB::table('login_logs')->insert([
                ['school_id' => $yugId, 'user_name' => 'school admin', 'user_email' => 'contact@projectworlds.com', 'role' => 'SCHOOL ADMIN', 'ip_address' => '2409:40e5:117b:34b9::9e7b', 'location' => 'Dhanbad, IN', 'device' => 'Chrome on Windows', 'created_at' => $now],
                ['school_id' => null, 'user_name' => 'Super Admin', 'user_email' => 'superadmin@example.com', 'role' => 'SUPERADMIN', 'ip_address' => '2409:40e5:117b:34b9::9e7b', 'location' => 'Dhanbad, IN', 'device' => 'Chrome on Windows', 'created_at' => $now->copy()->subMinutes(2)],
                ['school_id' => $yugId, 'user_name' => 'school admin', 'user_email' => 'contact@projectworlds.com', 'role' => 'SCHOOL ADMIN', 'ip_address' => '182.72.252.34', 'location' => 'Gurugram, IN', 'device' => 'Chrome on Windows', 'created_at' => $now->copy()->subMinutes(20)],
                ['school_id' => $yugId, 'user_name' => 'Amit Sharma', 'user_email' => 'amit@yugschool.com', 'role' => 'TEACHER', 'ip_address' => '103.24.88.12', 'location' => 'Raipur, IN', 'device' => 'Edge on Windows', 'created_at' => $now->copy()->subHours(2)],
            ]);
        }

        // Seed comms_logs
        if (!DB::table('comms_logs')->exists()) {
            $yugId = DB::table('schools')->where('name', 'like', '%YUG%')->value('id');
            DB::table('comms_logs')->insert([
                ['school_id' => $yugId, 'channel' => 'MAIL', 'recipient' => 'contact@projectworlds.com', 'status' => 'Sent', 'subject' => 'Monthly Subscription Invoice', 'created_at' => $now],
                ['school_id' => $yugId, 'channel' => 'FCMCHANNEL', 'recipient' => 'YUG-101', 'status' => 'Sent', 'subject' => 'Attendance Marked Present', 'created_at' => $now->copy()->subMinutes(15)],
                ['school_id' => $yugId, 'channel' => 'SMS', 'recipient' => '9876543210', 'status' => 'Sent', 'subject' => 'Fee Due Reminder', 'created_at' => $now->copy()->subMinutes(35)],
                ['school_id' => $yugId, 'channel' => 'WHATSAPP', 'recipient' => '9876543211', 'status' => 'Sent', 'subject' => 'Winter Break Notice', 'created_at' => $now->copy()->subHours(1)],
                ['school_id' => $yugId, 'channel' => 'TELEGRAMCHANNEL', 'recipient' => 'school_backup_bot', 'status' => 'Failed', 'subject' => 'Off-site DB Snapshot Alert', 'created_at' => $now->copy()->subHours(3)],
            ]);
        }
    }
}
