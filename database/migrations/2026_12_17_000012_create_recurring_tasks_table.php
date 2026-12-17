<?php

declare(strict_types=1);

use App\Enums\RecurrenceFrequency;
use App\Enums\TaskPriority;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recurring_tasks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('work_group_id')->nullable()->constrained('work_groups')->nullOnDelete();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->string('priority', 20)->default(TaskPriority::Medium->value);
            $table->string('frequency', 20)->default(RecurrenceFrequency::Weekly->value)->index();
            $table->unsignedSmallInteger('interval_every')->default(1);
            $table->json('days_of_week')->nullable();
            $table->unsignedTinyInteger('day_of_month')->nullable();
            $table->date('start_date')->index();
            $table->date('end_date')->nullable()->index();
            $table->time('scheduled_time')->default('09:00:00');
            $table->unsignedInteger('allocated_minutes')->nullable();
            $table->string('color', 20)->default('#4f46e5');
            $table->boolean('is_active')->default(true)->index();
            $table->date('last_generated_for_date')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('recurring_task_user', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('recurring_task_id')->constrained('recurring_tasks')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['recurring_task_id', 'user_id']);
        });

        Schema::table('tasks', function (Blueprint $table): void {
            $table->foreignId('recurring_task_id')
                ->nullable()
                ->after('work_group_id')
                ->constrained('recurring_tasks')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('recurring_task_id');
        });

        Schema::dropIfExists('recurring_task_user');
        Schema::dropIfExists('recurring_tasks');
    }
};
