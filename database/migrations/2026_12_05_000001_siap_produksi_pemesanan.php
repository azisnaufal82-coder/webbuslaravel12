<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Siap produksi:
 * - Kursi per pemesanan disimpan satu baris per kursi (booking_seats) dengan UNIQUE (schedule_id, seat_number)
 *   → dua orang tidak mungkin mendapat kursi yang sama walau memesan pada detik yang sama.
 * - Batas waktu bayar (expires_at) + data pembayaran sederhana (transfer + bukti) di bookings.
 * - Nomor HP pemesan, status aktif rute, dan index untuk pencarian jadwal yang cepat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('email');
        });

        Schema::table('routes', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('distance_km');
            $table->index(['origin', 'destination']);
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->index('departure_time');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('passenger_name')->nullable()->after('num_of_seats');
            $table->string('passenger_phone', 20)->nullable()->after('passenger_name');
            $table->timestamp('expires_at')->nullable()->after('status');
            $table->string('payment_method', 30)->nullable()->after('expires_at');
            $table->string('payment_proof')->nullable()->after('payment_method');
            $table->timestamp('paid_at')->nullable()->after('payment_proof');
            $table->timestamp('cancelled_at')->nullable()->after('paid_at');
            $table->index(['schedule_id', 'status']);
            $table->index(['status', 'expires_at']);
        });

        Schema::create('booking_seats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('schedule_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('seat_number');
            $table->timestamps();
            $table->unique(['schedule_id', 'seat_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_seats');

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['schedule_id', 'status']);
            $table->dropIndex(['status', 'expires_at']);
            $table->dropColumn(['passenger_name', 'passenger_phone', 'expires_at', 'payment_method', 'payment_proof', 'paid_at', 'cancelled_at']);
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->dropIndex(['departure_time']);
        });

        Schema::table('routes', function (Blueprint $table) {
            $table->dropIndex(['origin', 'destination']);
            $table->dropColumn('is_active');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('phone');
        });
    }
};
