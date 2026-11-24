@extends('layouts.public')
@section('title', 'Peta Sekolah')

@section('content')
<div class="toolbar">
    <label>Jenjang
        <select id="filter-jenjang">
            <option value="">Semua jenjang</option>
            <option value="SD">SD</option>
            <option value="SMP">SMP</option>
            <option value="SMA">SMA</option>
            <option value="SMK">SMK</option>
        </select>
    </label>

    <label>Status
        <select id="filter-status">
            <option value="">Semua status</option>
            <option value="Negeri">Negeri</option>
            <option value="Swasta">Swasta</option>
        </select>
    </label>

    <span id="jumlah"></span>

    <button type="button" id="unduh">Unduh GeoJSON</button>
</div>

<div id="peta" class="peta"></div>
@endsection

@push('scripts')
<script>
    const map = Peta.buat('peta');
    const lapisan = L.layerGroup().addTo(map);

    let tampil = []; // fitur yang sedang tampil (isi berkas unduhan)

    async function muat() {
        const jenjang = document.getElementById('filter-jenjang').value;
        const status = document.getElementById('filter-status').value;

        try {
            const fitur = await Peta.ambilSekolah(jenjang, status);

            tampil = fitur;
            lapisan.clearLayers();

            fitur.forEach((f) => {
                L.marker(Peta.latlng(f))
                    .bindPopup(Peta.popup(f))
                    .addTo(lapisan);
            });

            document.getElementById('jumlah').textContent =
                fitur.length + ' sekolah';

            if (fitur.length > 0) {
                map.fitBounds(L.latLngBounds(fitur.map(Peta.latlng)).pad(0.1));
            }
        } catch (e) {
            document.getElementById('jumlah').textContent =
                'Gagal memuat data';
        }
    }

    function unduh() {
        if (tampil.length === 0) {
            alert('Tidak ada data untuk diunduh.');
            return;
        }

        const isi = JSON.stringify(
            { type: 'FeatureCollection', features: tampil },
            null,
            2
        );

        const nama = ['sekolah',
            document.getElementById('filter-jenjang').value,
            document.getElementById('filter-status').value,
        ].filter(Boolean).join('-').toLowerCase() + '.geojson';

        const url = URL.createObjectURL(
            new Blob([isi], { type: 'application/geo+json' })
        );

        const a = document.createElement('a');
        a.href = url;
        a.download = nama;
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(url);
    }

    document.getElementById('filter-jenjang').addEventListener('change', muat);
    document.getElementById('filter-status').addEventListener('change', muat);
    document.getElementById('unduh').addEventListener('click', unduh);

    muat();
</script>
@endpush