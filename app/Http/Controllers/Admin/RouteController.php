<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Route as BusRoute;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RouteController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->input('q', ''));

        $routes = BusRoute::query()
            ->withCount('schedules')
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('origin', 'like', "%{$q}%")->orWhere('destination', 'like', "%{$q}%")))
            ->orderBy('origin')->orderBy('destination')
            ->paginate(15)
            ->withQueryString();

        return view('admin.routes.index', compact('routes', 'q'));
    }

    public function store(Request $request)
    {
        BusRoute::create($this->validasi($request));

        return back()->with('success', 'Rute berhasil ditambahkan.');
    }

    public function update(Request $request, BusRoute $route)
    {
        $route->update($this->validasi($request, $route));

        return back()->with('success', 'Rute berhasil diperbarui.');
    }

    public function destroy(BusRoute $route)
    {
        $jumlah = $route->schedules()->count();
        if ($jumlah > 0) {
            return back()->with('error', "Rute {$route->nama()} masih dipakai {$jumlah} jadwal. Nonaktifkan rute saja agar tidak muncul di pencarian.");
        }

        $route->delete();

        return back()->with('success', 'Rute berhasil dihapus.');
    }

    private function validasi(Request $request, ?BusRoute $route = null): array
    {
        $data = $request->validate([
            'origin' => ['required', 'string', 'max:100'],
            'destination' => ['required', 'string', 'max:100', 'different:origin',
                Rule::unique('routes')->where(fn ($q) => $q->where('origin', trim((string) $request->input('origin'))))->ignore($route?->id)],
            'distance_km' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'destination.different' => 'Kota tujuan harus berbeda dengan kota asal.',
            'destination.unique' => 'Rute dengan asal dan tujuan ini sudah ada.',
        ]);

        $data['origin'] = trim($data['origin']);
        $data['destination'] = trim($data['destination']);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
