<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tipe kamar per kos: harga sewa, ukuran, kapasitas dan fasilitas kamar.
 * Kamar dengan spesifikasi sama cukup memakai satu tipe.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->string('size', 30)->nullable();
            $table->unsignedTinyInteger('capacity')->default(1);
            $table->unsignedBigInteger('price_monthly');
            $table->unsignedBigInteger('deposit')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['property_id', 'name']);
        });

        Schema::create('facility_room_type', function (Blueprint $table) {
            $table->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_type_id')->constrained()->cascadeOnDelete();
            $table->primary(['facility_id', 'room_type_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facility_room_type');
        Schema::dropIfExists('room_types');
    }
};
