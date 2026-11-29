<?php

namespace App\Http\Controllers;

use App\Models\Sekolah;
use Illuminate\Http\Request;
use App\Support\Geometri;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class PetaController extends Controller
{
    public function index()
    {
        return view('peta.index');
    }

    public function cari()
    {
        return view('peta.cari');
    }

    public function klaster()
    {
        return view('peta.klaster');
    }

    public function panas()
    {
        return view('peta.panas');
    }

    // Halaman rute sekolah
    public function rute()
    {
        return view('peta.rute');
    }

    // Halaman cek alamat
    public function alamat()
    {
        return view('peta.alamat');
    }
    // Data GeoJSON sekolah
    public function geojson(Request $request)
    {
        $request->validate([
            // Urutan bbox: barat, selatan, timur, utara
            'bbox' => ['nullable', 'regex:/^-?\d+(\.\d+)?(,-?\d+(\.\d+)?){3}$/'],
        ]);

        // Permintaan dengan bbox bervariasi dan tidak disimpan di cache
        if ($request->filled('bbox')) {
            return response()->json($this->susunGeojson($request));
        }

        // Kunci memuat nomor versi, sehingga naiknya versi membuat cache lama tidak terpakai
        $kunci = 'peta.sekolah.'
            . Cache::get('peta.versi', 0) . '.'
            . md5(json_encode([$request->jenjang, $request->status]));

        $data = Cache::remember(
            $kunci,
            now()->addMinutes(5),
            fn () => $this->susunGeojson($request)
        );

        return response()->json($data);
    }

    // Menyusun GeoJSON sekolah dari database
    private function susunGeojson(Request $request): array
    {
        $maks = 5000;

        $features = Sekolah::with('profil')
            ->when($request->jenjang, fn ($q, $j) => $q->where('jenjang', $j))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->bbox, function ($q, $bbox) use ($maks) {
                [$barat, $selatan, $timur, $utara] =
                    array_map('floatval', explode(',', $bbox));

                $q->whereBetween('longitude', [$barat, $timur])
                    ->whereBetween('latitude', [$selatan, $utara])
                    ->orderBy('id')
                    ->limit($maks);
            })
            ->get()
            ->map(fn ($s) => [
                'type' => 'Feature',
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [$s->longitude, $s->latitude],
                ],
                'properties' => [
                    'npsn' => $s->npsn,
                    'nama' => $s->nama,
                    'jenjang' => $s->jenjang,
                    'status' => $s->status,
                    'alamat' => $s->alamat,
                    'kecamatan' => $s->kecamatan,
                    'telepon' => $s->telepon,
                    'kepala_sekolah' => $s->profil?->kepala_sekolah,
                    'akreditasi' => $s->profil?->akreditasi,
                    'jumlah_siswa' => $s->profil?->jumlah_siswa,
                    'jumlah_guru' => $s->profil?->jumlah_guru,
                ],
            ])
            ->all();

                return [
            'type' => 'FeatureCollection',
            'features' => $features,
            'truncated' => $request->filled('bbox')
                && count($features) >= $maks,
        ];
    }

    public function gabungan()
    {
        return view('peta.gabungan');
    }

    public function batas()
    {
        return view('peta.batas');
    }

    public function dinamis()
    {
        return view('peta.dinamis');
    }

    // Halaman peta wilayah
    public function wilayah()
    {
        return view('peta.wilayah');
    }

    // Data GeoJSON wilayah
    public function geojsonWilayah(Request $request)
    {
        $features = Sekolah::with('profil')
            ->when($request->jenjang, fn ($q, $j) => $q->where('jenjang', $j))
            ->get()
            ->groupBy('kecamatan')
            ->map(function ($kelompok, $kecamatan) {
                $titik = $kelompok
                    ->map(fn ($s) => [$s->longitude, $s->latitude])
                    ->all();

                $hull = Geometri::convexHull($titik);

                // Poligon memerlukan minimal 3 titik yang tidak segaris
                if (count($hull) < 3) {
                    return null;
                }

                $hull[] = $hull[0];

                return [
                    'type' => 'Feature',
                    'geometry' => [
                        'type' => 'Polygon',
                        'coordinates' => [$hull],
                    ],
                    'properties' => [
                        'kecamatan' => $kecamatan,
                        'jumlah_sekolah' => $kelompok->count(),
                        'jumlah_siswa' => (int) $kelompok->sum(
                            fn ($s) => $s->profil?->jumlah_siswa ?? 0
                        ),
                    ],
                ];
            })
            ->filter()
            ->values();

        return response()->json([
            'type' => 'FeatureCollection',
            'features' => $features,
        ]);
    }

    // API pencarian sekolah di sekitar lokasi pengguna
    public function sekitar(Request $request)
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'radius' => ['nullable', 'integer', 'between:1,20000'],
        ]);

        $radius = $data['radius'] ?? 1000;

        $baris = DB::select(
            'select npsn, nama, jenjang,
                    extensions.ST_Distance(lokasi, titik.g) as jarak
             from sekolahs,
                  (
                    select extensions.ST_SetSRID(
                        extensions.ST_MakePoint(?::float8, ?::float8),
                        4326
                    )::extensions.geography as g
                  ) as titik
             where extensions.ST_DWithin(lokasi, titik.g, ?::float8)
             order by jarak',
            [$data['lng'], $data['lat'], $radius]
        );

        return response()->json($baris);
    }
}
