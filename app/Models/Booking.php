<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Booking extends Model
{
    use HasFactory;

    public const PENDING = 'pending';
    public const CONFIRMED = 'confirmed';
    public const CANCELLED = 'cancelled';

    /** Menit untuk menyelesaikan pembayaran sebelum kursi dilepas otomatis. */
    public const BATAS_BAYAR_MENIT = 30;

    protected $fillable = [
        'user_id',
        'schedule_id',
        'booking_code',
        'num_of_seats',
        'passenger_name',
        'passenger_phone',
        'total_price',
        'status',
        'expires_at',
        'payment_method',
        'payment_proof',
        'paid_at',
        'cancelled_at',
    ];

    protected $casts = [
        'total_price' => 'decimal:2',
        'expires_at' => 'datetime',
        'paid_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Booking $booking) {
            if (empty($booking->booking_code)) {
                $booking->booking_code = static::kodeBaru();
            }
        });
    }

    /** Kode booking unik, mudah dibaca (tanpa 0/O/1/I): BT-7K3QX9. */
    public static function kodeBaru(): string
    {
        do {
            $kode = 'BT-' . strtoupper(Str::random(6));
            $kode = strtr($kode, ['0' => '8', 'O' => 'Q', '1' => '7', 'I' => 'J', 'L' => 'K']);
        } while (static::where('booking_code', $kode)->exists());

        return $kode;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function schedule()
    {
        return $this->belongsTo(Schedule::class);
    }

    public function seats()
    {
        return $this->hasMany(BookingSeat::class)->orderBy('seat_number');
    }

    /** Pemesanan yang masih memegang kursi: lunas, atau menunggu bayar dan belum lewat batas waktu. */
    public function scopeMemegangKursi($query)
    {
        return $query->where(function ($q) {
            $q->where('status', self::CONFIRMED)
              ->orWhere(function ($q) {
                  $q->where('status', self::PENDING)
                    ->where(function ($q) {
                        $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                    });
              });
        });
    }

    public function sudahKedaluwarsa(): bool
    {
        return $this->status === self::PENDING && $this->expires_at && $this->expires_at->isPast();
    }

    public function bisaDibatalkanPemesan(): bool
    {
        return $this->status === self::PENDING && optional($this->schedule)->departure_time?->isFuture();
    }

    public function nomorKursi(): string
    {
        return $this->seats->pluck('seat_number')->implode(', ');
    }

    public function labelStatus(): string
    {
        if ($this->sudahKedaluwarsa()) {
            return 'Kedaluwarsa';
        }

        return [
            self::PENDING => $this->payment_proof ? 'Menunggu Verifikasi' : 'Menunggu Pembayaran',
            self::CONFIRMED => 'Lunas',
            self::CANCELLED => 'Dibatalkan',
        ][$this->status] ?? ucfirst($this->status);
    }

    public function warnaStatus(): string
    {
        if ($this->sudahKedaluwarsa()) {
            return 'secondary';
        }

        return [
            self::PENDING => 'warning',
            self::CONFIRMED => 'success',
            self::CANCELLED => 'danger',
        ][$this->status] ?? 'light';
    }
}
