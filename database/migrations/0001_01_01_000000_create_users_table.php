<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            // Kosong sehingga guru yang didaftarkan awal log masuk buat kali pertama.
            $table->string('google_id')->nullable()->unique();
            $table->string('name');
            $table->string('email')->unique();
            $table->enum('role', ['guru', 'murid'])->default('murid');
            // Hanya untuk murid, diisi semasa log masuk pertama.
            $table->unsignedTinyInteger('year_level')->nullable();
            $table->string('class_name', 30)->nullable();
            // Disediakan untuk modul gamifikasi PSM2.
            $table->unsignedInteger('xp_points')->default(0);
            $table->unsignedInteger('current_level')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
