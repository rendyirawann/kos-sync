<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengajuan sewa kamar dari calon penyewa. Harga disimpan sebagai snapshot
 * supaya perubahan tarif tidak mengubah tagihan yang sudah berjalan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 24)->unique();
            $table->foreignId('property_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();

            $table->string('customer_name', 120);
            $table->string('customer_phone', 20)->index();
            $table->string('customer_email', 150);
            $table->string('customer_gender', 10)->nullable();
            $table->string('customer_occupation', 100)->nullable();

            $table->date('start_date');
            $table->unsignedSmallInteger('duration_months');
            $table->unsignedBigInteger('monthly_price');
            $table->unsignedBigInteger('deposit')->default(0);
            $table->unsignedBigInteger('total_amount');
            $table->text('notes')->nullable();

            $table->string('status', 20)->default('pending')->index();
            $table->text('admin_notes')->nullable();
            $table->timestamp('payment_due_at')->nullable()->index();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['room_id', 'status']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
