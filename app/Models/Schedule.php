<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'bus_id',
        'route_id',
        'departure_time',
        'arrival_time',
        'price',
    ];

    protected $casts = [
        'departure_time' => 'datetime',
        'arrival_time' => 'datetime',
        'price' => 'decimal:2',
    ];

    public function bus()
    {
        return $this->belongsTo(Bus::class);
    }

    public function route()
    {
        return $this->belongsTo(Route::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function bookingSeats()
    {
        return $this->hasMany(BookingSeat::class);
    }

    /** Jadwal yang masih bisa dipesan (belum berangkat). */
    public function scopeAkanDatang($query)
    {
        return $query->where('departure_time', '>', now());
    }

    /**
     * Tambahkan kolom kursi_terpakai (jumlah kursi yang dipegang pemesanan aktif) dalam SATU query,
     * supaya daftar jadwal tidak menjalankan query per baris (N+1).
     */
    public function scopeDenganKursiTerpakai($query)
    {
        return $query->withSum(['bookings as kursi_terpakai' => fn ($q) => $q->memegangKursi()], 'num_of_seats');
    }

    /** Nomor kursi yang sudah dipegang pemesanan aktif. */
    public function kursiTerisi(): array
    {
        return BookingSeat::query()
            ->where('schedule_id', $this->id)
            ->whereHas('booking', fn ($q) => $q->memegangKursi())
            ->pluck('seat_number')
            ->map(fn ($n) => (int) $n)
            ->all();
    }

    public function kursiTersisa(): int
    {
        $terpakai = $this->kursi_terpakai
            ?? $this->bookings()->memegangKursi()->sum('num_of_seats');

        return max(0, (int) ($this->bus->capacity ?? 0) - (int) $terpakai);
    }

    public function durasi(): string
    {
        if (! $this->arrival_time) {
            return '-';
        }
        $menit = $this->departure_time->diffInMinutes($this->arrival_time);

        return intdiv($menit, 60) . 'j ' . ($menit % 60) . 'm';
    }
}
