<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Jadual 4.9 hingga 4.12 dalam laporan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('topic_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('total_questions');
            $table->unsignedInteger('correct_count');
            $table->decimal('score_percentage', 5, 2);
            $table->unsignedInteger('xp_earned');
            $table->dateTime('completed_at');

            $table->index(['user_id', 'completed_at']);
        });

        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('quiz_sessions')->cascadeOnDelete();
            $table->string('question_expression', 50);
            $table->unsignedInteger('correct_answer');
            $table->unsignedInteger('student_answer');
            $table->boolean('is_correct');
        });

        Schema::create('badges', function (Blueprint $table) {
            $table->id();
            $table->string('badge_name', 100)->unique();
            $table->text('description');
            $table->string('icon_path');
            $table->unsignedInteger('xp_threshold');
            // Kosong: ambang dikira daripada semua XP. Diisi: daripada XP operasi itu sahaja.
            $table->enum('operation_type', ['tambah', 'tolak', 'darab', 'bahagi'])->nullable();
        });

        Schema::create('user_badges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('badge_id')->constrained()->cascadeOnDelete();
            $table->dateTime('awarded_at');

            $table->unique(['user_id', 'badge_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_badges');
        Schema::dropIfExists('badges');
        Schema::dropIfExists('quiz_attempts');
        Schema::dropIfExists('quiz_sessions');
    }
};
