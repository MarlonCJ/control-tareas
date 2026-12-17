<?php

declare(strict_types=1);

use App\Enums\WorkGroupRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_group_user', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('work_group_id')->constrained('work_groups')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 20)->default(WorkGroupRole::Member->value);
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();

            $table->unique(['work_group_id', 'user_id']);
            $table->index(['user_id', 'work_group_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_group_user');
    }
};
