<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Schedule;
use App\Notifications\StatusPemesanan;
use App\Services\Notifikasi;
use App\Services\Pemesanan;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public const MAKS_KURSI = 6;

    public function index()
    {
        $bookings = Auth::user()->bookings()
            ->with(['schedule.bus', 'schedule.route', 'seats'])
            ->latest()
            ->paginate(10);

        return view('user.bookings', compact('bookings'));
    }

    public function store(Request $request)
    {
        // "0812-3456 7890" → "081234567890" (orang sering mengetik HP dengan spasi/tanda hubung)
        $request->merge(['passenger_phone' => preg_replace('/[\s\-().]/', '', (string) $request->input('passenger_phone'))]);

        $data = $request->validate([
            'schedule_id' => ['required', 'integer', 'exists:schedules,id'],
            'seats' => ['required', 'array', 'min:1', 'max:' . self::MAKS_KURSI],
            'seats.*' => ['required', 'integer', 'min:1', 'distinct'],
            'passenger_name' => ['required', 'string', 'max:100'],
            'passenger_phone' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
        ], [
            'seats.required' => 'Pilih minimal 1 kursi.',
            'seats.max' => 'Maksimal ' . self::MAKS_KURSI . ' kursi per pemesanan.',
            'passenger_phone.regex' => 'Nomor HP tidak valid (contoh: 081234567890).',
        ]);

        $kursi = array_map('intval', $data['seats']);
        sort($kursi);

        // Lepas kursi kedaluwarsa jadwal ini dulu (transaksi sendiri), supaya kursinya bisa dipesan lagi.
        Pemesanan::lepasKedaluwarsa((int) $data['schedule_id']);

        try {
            $booking = $this->buatPemesanan($data, $kursi);
        } catch (UniqueConstraintViolationException) {
            // Pengaman terakhir: dua pemesanan menembus pengecekan bersamaan → database menolak yang kedua.
            throw ValidationException::withMessages(['seats' => 'Kursi yang Anda pilih baru saja dipesan orang lain. Silakan pilih kursi lain.']);
        }

        Notifikasi::statusPemesanan($booking->id, StatusPemesanan::DIBUAT);

        return redirect()->route('user.bookings.show', $booking)
            ->with('success', 'Kursi berhasil dipesan. Selesaikan pembayaran dalam ' . Booking::BATAS_BAYAR_MENIT . ' menit.');
    }

    private function buatPemesanan(array $data, array $kursi): Booking
    {
        return DB::transaction(function () use ($data, $kursi) {
            // Kunci baris jadwal: pemesanan untuk jadwal yang sama diproses bergantian, bukan bersamaan.
            $schedule = Schedule::with('bus')->lockForUpdate()->findOrFail($data['schedule_id']);

            if (! $schedule->departure_time->isFuture()) {
                throw ValidationException::withMessages(['schedule_id' => 'Jadwal ini sudah berangkat.']);
            }
            if (! optional($schedule->route)->is_active) {
                throw ValidationException::withMessages(['schedule_id' => 'Rute ini sedang tidak melayani pemesanan.']);
            }

            $kapasitas = (int) $schedule->bus->capacity;
            if (max($kursi) > $kapasitas) {
                throw ValidationException::withMessages(['seats' => "Nomor kursi tidak tersedia (bus ini {$kapasitas} kursi)."]);
            }

            $bentrok = array_values(array_intersect($kursi, $schedule->kursiTerisi()));
            if ($bentrok) {
                throw ValidationException::withMessages(['seats' => 'Kursi ' . implode(', ', $bentrok) . ' baru saja dipesan orang lain. Silakan pilih kursi lain.']);
            }

            $booking = Booking::create([
                'user_id' => Auth::id(),
                'schedule_id' => $schedule->id,
                'num_of_seats' => count($kursi),
                'passenger_name' => $data['passenger_name'],
                'passenger_phone' => $data['passenger_phone'],
                'total_price' => $schedule->price * count($kursi),
                'status' => Booking::PENDING,
                'expires_at' => now()->addMinutes(Booking::BATAS_BAYAR_MENIT),
            ]);

            foreach ($kursi as $no) {
                // UNIQUE(schedule_id, seat_number) di database = pengaman terakhir dari kursi ganda.
                BookingSeat::create(['booking_id' => $booking->id, 'schedule_id' => $schedule->id, 'seat_number' => $no]);
            }

            return $booking;
        }, 3);
    }

    public function show(Booking $booking)
    {
        $this->pastikanPemilik($booking);
        $booking->load(['schedule.bus', 'schedule.route', 'seats']);

        return view('user.booking-show', compact('booking'));
    }

    public function uploadProof(Request $request, Booking $booking)
    {
        $this->pastikanPemilik($booking);

        $request->validate([
            'payment_proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'payment_proof.max' => 'Ukuran bukti transfer maksimal 2 MB.',
        ]);

        if ($booking->status !== Booking::PENDING || $booking->sudahKedaluwarsa()) {
            return back()->with('error', 'Pemesanan ini tidak bisa dibayar lagi. Silakan pesan ulang.');
        }

        $lama = $booking->payment_proof;
        $path = $request->file('payment_proof')->store('bukti-bayar', 'local');
        $booking->update(['payment_proof' => $path, 'payment_method' => 'transfer']);
        if ($lama) {
            Storage::disk('local')->delete($lama);
        }

        Notifikasi::buktiTransferMasuk($booking->id);

        return back()->with('success', 'Bukti transfer terkirim. Admin akan memverifikasi pembayaran Anda.');
    }

    public function cancel(Booking $booking)
    {
        $this->pastikanPemilik($booking);
        $booking->load('schedule');

        if (! $booking->bisaDibatalkanPemesan()) {
            return back()->with('error', 'Pemesanan yang sudah lunas atau sudah berangkat tidak bisa dibatalkan sendiri. Hubungi admin.');
        }

        Pemesanan::batalkan($booking);

        return redirect()->route('user.bookings')->with('success', 'Pemesanan ' . $booking->booking_code . ' dibatalkan dan kursi dilepas.');
    }

    private function pastikanPemilik(Booking $booking): void
    {
        // 404, bukan 403: orang lain tidak perlu tahu kode booking itu ada.
        abort_unless($booking->user_id === Auth::id(), 404);
    }
}
