<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('topics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title', 100);
            $table->enum('operation_type', ['tambah', 'tolak', 'darab', 'bahagi']);
            $table->unsignedTinyInteger('year_level');
            $table->unsignedInteger('min_value');
            $table->unsignedInteger('max_value');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['operation_type', 'year_level', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topics');
    }
};
