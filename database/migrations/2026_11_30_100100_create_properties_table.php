<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Properti kos milik pemilik (mis. Kos A, Kos B) beserta fasilitas bersamanya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('gender_type', 10)->default('campur')->index();
            $table->string('tagline', 160)->nullable();
            $table->text('description')->nullable();
            $table->text('rules')->nullable();
            $table->string('address', 255);
            $table->string('city', 80)->index();
            $table->string('district', 80)->nullable();
            $table->string('maps_url', 500)->nullable();
            $table->string('whatsapp', 20)->nullable();
            $table->boolean('is_published')->default(false)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('facility_property', function (Blueprint $table) {
            $table->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->primary(['facility_id', 'property_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facility_property');
        Schema::dropIfExists('properties');
    }
};
