<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ready_templates', function (Blueprint $table) {
            $table->string('thumbnail_path')->nullable()->after('preview_text');
            $table->longText('content_html')->nullable()->after('thumbnail_path');
            $table->longText('design_json')->nullable()->after('content_html');
        });
    }

    public function down(): void
    {
        Schema::table('ready_templates', function (Blueprint $table) {
            $table->dropColumn(['thumbnail_path', 'content_html', 'design_json']);
        });
    }
};
