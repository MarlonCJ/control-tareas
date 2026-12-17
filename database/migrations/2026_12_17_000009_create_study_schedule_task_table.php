<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('study_schedule_task', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('study_schedule_id')->constrained('study_schedules')->cascadeOnDelete();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->unsignedSmallInteger('planned_minutes')->nullable();
            $table->timestamps();

            $table->unique(['study_schedule_id', 'task_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('study_schedule_task');
    }
};
