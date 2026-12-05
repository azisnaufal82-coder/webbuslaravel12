<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bus;
use App\Models\BookingSeat;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BusController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->input('q', ''));

        $buses = Bus::query()
            ->withCount('schedules')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                      ->orWhere('bus_class', 'like', "%{$q}%")
                      ->orWhere('plate_number', 'like', "%{$q}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.buses.index', compact('buses', 'q'));
    }

    public function create()
    {
        return view('admin.buses.create', ['bus' => new Bus()]);
    }

    public function store(Request $request)
    {
        Bus::create($this->validasi($request));

        return redirect()->route('admin.buses.index')->with('success', 'Bus berhasil ditambahkan.');
    }

    public function edit(Bus $bus)
    {
        return view('admin.buses.edit', compact('bus'));
    }

    public function update(Request $request, Bus $bus)
    {
        $data = $this->validasi($request, $bus);

        // Kapasitas tidak boleh lebih kecil dari nomor kursi yang sudah dipesan di jadwal yang akan datang.
        $kursiTertinggi = (int) BookingSeat::query()
            ->whereHas('schedule', fn ($s) => $s->where('bus_id', $bus->id)->akanDatang())
            ->max('seat_number');
        if ($data['capacity'] < $kursiTertinggi) {
            return back()->withInput()->withErrors(['capacity' => "Kapasitas minimal {$kursiTertinggi}: kursi nomor {$kursiTertinggi} sudah dipesan di jadwal yang akan datang."]);
        }

        $bus->update($data);

        return redirect()->route('admin.buses.index')->with('success', 'Bus berhasil diperbarui.');
    }

    public function destroy(Bus $bus)
    {
        $jumlah = $bus->schedules()->count();
        if ($jumlah > 0) {
            return back()->with('error', "Bus {$bus->name} tidak bisa dihapus karena masih punya {$jumlah} jadwal. Hapus atau pindahkan jadwalnya dulu.");
        }

        $bus->delete();

        return redirect()->route('admin.buses.index')->with('success', 'Bus berhasil dihapus.');
    }

    private function validasi(Request $request, ?Bus $bus = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'bus_class' => ['required', 'string', 'max:50'],
            'capacity' => ['required', 'integer', 'min:1', 'max:80'],
            'plate_number' => ['required', 'string', 'max:20', Rule::unique('buses', 'plate_number')->ignore($bus?->id)],
            'facilities' => ['nullable', 'string', 'max:500'],
        ]);

        $data['name'] = trim($data['name']);
        $data['bus_class'] = trim($data['bus_class']);
        $data['plate_number'] = strtoupper(preg_replace('/\s+/', ' ', trim($data['plate_number'])));
        $data['facilities'] = isset($data['facilities'])
            ? implode(', ', array_filter(array_map('trim', explode(',', $data['facilities']))))
            : null;

        return $data;
    }
}
