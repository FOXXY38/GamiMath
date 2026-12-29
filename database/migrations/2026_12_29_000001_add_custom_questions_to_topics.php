<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('topics', function (Blueprint $table) {
            // rawak: dijana daripada julat. sendiri: soalan ditulis oleh guru.
            $table->enum('question_source', ['rawak', 'sendiri'])->default('rawak')->after('year_level');
        });

        Schema::create('custom_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('topic_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('left_number');
            $table->unsignedInteger('right_number');
            $table->unsignedTinyInteger('position');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_questions');
        Schema::table('topics', fn (Blueprint $table) => $table->dropColumn('question_source'));
    }
};
