<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Master fasilitas (WiFi, AC, kamar mandi dalam, parkir, ...).
 *
 * Satu fasilitas bisa dipasang ke kos (fasilitas bersama) maupun ke tipe
 * kamar (fasilitas di dalam kamar) lewat dua tabel pivot.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facilities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('icon', 30)->default('check');
            $table->string('scope', 20)->default('both')->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facilities');
    }
};
