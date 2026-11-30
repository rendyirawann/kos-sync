<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Unit kamar fisik (A-01, A-02, ...). Status menentukan apakah kamar tampil
 * sebagai "tersedia" di landing page.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_type_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('floor', 10)->nullable();
            $table->string('status', 20)->default('available')->index();
            $table->unsignedBigInteger('price_override')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['property_id', 'code']);
            $table->index(['room_type_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
