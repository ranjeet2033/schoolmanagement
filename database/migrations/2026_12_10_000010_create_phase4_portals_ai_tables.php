<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('alumni', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->string('name'); // alumnus name
            $t->string('graduation_year');
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->string('occupation')->nullable();
            $t->string('rsvp_status')->default('Registered');
            $t->timestamps();
        });

        Schema::create('school_pages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->string('name'); // page title
            $t->string('slug');
            $t->string('section_type')->default('Website Page'); // Website Page | Creative | Compliance
            $t->text('body');
            $t->string('status')->default('Published');
            $t->timestamps();
        });

        Schema::create('biometric_devices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->string('name'); // device name
            $t->string('device_type')->default('ZKTeco ADMS'); // ZKTeco ADMS | eSSL | QR Scanner
            $t->string('serial_number');
            $t->string('ip_address')->nullable();
            $t->string('status')->default('Online');
            $t->timestamps();
        });

        Schema::create('cctv_cameras', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->string('name'); // camera label
            $t->string('location');
            $t->string('stream_url')->nullable();
            $t->string('parent_consent')->default('Enabled');
            $t->string('status')->default('Active');
            $t->timestamps();
        });

        Schema::create('kb_articles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
            $t->string('category')->default('General');
            $t->string('name'); // question / title
            $t->text('answer');
            $t->string('status')->default('Published');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['kb_articles', 'cctv_cameras', 'biometric_devices', 'school_pages', 'alumni'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
