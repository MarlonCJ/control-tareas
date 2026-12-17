<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('app_name', 100)->default('Control Tareas');
            $table->string('app_tagline', 160)->nullable();
            $table->string('primary_color', 20)->default('#0f172a');
            $table->string('accent_color', 20)->default('#4f46e5');
            $table->string('sidebar_bg_color', 20)->default('#0f172a');
            $table->string('sidebar_text_color', 20)->default('#e2e8f0');
            $table->string('logo_path', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
    }
};
