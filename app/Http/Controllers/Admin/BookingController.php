<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\Pemesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'verifikasi', 'confirmed', 'cancelled'])],
            'q' => ['nullable', 'string', 'max:100'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
        ]);
        $status = $f['status'] ?? '';
        $q = trim($f['q'] ?? '');
        $startDate = $f['start_date'] ?? '';
        $endDate = $f['end_date'] ?? '';

        $bookings = Booking::query()
            ->with(['user', 'schedule.bus', 'schedule.route', 'seats'])
            ->when($status === 'verifikasi', fn ($w) => $w->where('status', Booking::PENDING)->whereNotNull('payment_proof'))
            ->when($status !== '' && $status !== 'verifikasi', fn ($w) => $w->where('status', $status))
            ->when($q !== '', function ($w) use ($q) {
                $w->where(function ($w) use ($q) {
                    $w->where('booking_code', 'like', "%{$q}%")
                      ->orWhere('passenger_name', 'like', "%{$q}%")
                      ->orWhereHas('user', fn ($u) => $u->where('email', 'like', "%{$q}%")->orWhere('name', 'like', "%{$q}%"));
                });
            })
            ->when($startDate || $endDate, function ($w) use ($startDate, $endDate) {
                $w->whereHas('schedule', function ($s) use ($startDate, $endDate) {
                    if ($startDate) {
                        $s->whereDate('departure_time', '>=', $startDate);
                    }
                    if ($endDate) {
                        $s->whereDate('departure_time', '<=', $endDate);
                    }
                });
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $menungguVerifikasi = Booking::where('status', Booking::PENDING)->whereNotNull('payment_proof')->count();

        return view('admin.bookings.index', compact('bookings', 'status', 'q', 'startDate', 'endDate', 'menungguVerifikasi'));
    }

    public function show(Booking $booking)
    {
        $booking->load(['user', 'schedule.bus', 'schedule.route', 'seats']);

        return view('admin.bookings.show', compact('booking'));
    }

    /** Admin hanya boleh: konfirmasi pembayaran (pending → lunas) atau membatalkan (melepas kursi). */
    public function update(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([Booking::CONFIRMED, Booking::CANCELLED])],
        ]);

        if ($booking->status === Booking::CANCELLED) {
            return back()->with('error', 'Pemesanan sudah dibatalkan dan kursinya sudah dilepas; tidak bisa diubah lagi.');
        }

        if ($data['status'] === Booking::CONFIRMED) {
            if ($booking->status !== Booking::PENDING) {
                return back()->with('error', 'Pemesanan ini sudah lunas.');
            }
            if ($booking->sudahKedaluwarsa()) {
                return back()->with('error', 'Batas waktu bayar sudah lewat dan belum ada bukti transfer.');
            }
            Pemesanan::konfirmasi($booking);

            return back()->with('success', "Pembayaran {$booking->booking_code} dikonfirmasi (lunas).");
        }

        Pemesanan::batalkan($booking);

        return back()->with('success', "Pemesanan {$booking->booking_code} dibatalkan, kursi dilepas.");
    }

    /** Bukti transfer disimpan di disk privat; hanya admin yang bisa melihat. */
    public function proof(Booking $booking)
    {
        abort_unless($booking->payment_proof && Storage::disk('local')->exists($booking->payment_proof), 404);

        return Storage::disk('local')->response($booking->payment_proof);
    }
}
