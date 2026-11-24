@extends('layouts.public')
@section('title', 'Peta Dinamis')

@push('styles')
<link rel="stylesheet"
      href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.css">
<link rel="stylesheet"
      href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.Default.css">
@endpush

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
    <small id="bbox" style="color: #6b7280; font-family: monospace;"></small>
</div>

<div id="peta" class="peta"></div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet.markercluster@1.4.1/dist/leaflet.markercluster.js"></script>
<script>
    const map = Peta.buat('peta', 14);

    const klaster = L.markerClusterGroup({
        showCoverageOnHover: false,
        maxClusterRadius: 60,
        disableClusteringAtZoom: 17,
        chunkedLoading: true,
    });

    map.addLayer(klaster);

    const penanda = new Map(); // npsn => marker yang sedang ada di klaster

    let kontrol = null; // untuk membatalkan permintaan yang sudah usang
    let tunda;
    let permintaan = 0;

    // Menyamakan isi klaster dengan data terbaru tanpa membuat ulang semuanya,
    // sehingga popup yang sedang terbuka tidak ikut tertutup saat peta bergeser.
    function sinkron(fitur) {
        const ada = new Set(fitur.map((f) => f.properties.npsn));
        const buang = [];
        const tambah = [];

        penanda.forEach((marker, npsn) => {
            if (!ada.has(npsn)) {
                buang.push(marker);
                penanda.delete(npsn);
            }
        });

        fitur.forEach((f) => {
            if (penanda.has(f.properties.npsn)) return;

            const marker = L.marker(Peta.latlng(f)).bindPopup(Peta.popup(f));
            penanda.set(f.properties.npsn, marker);
            tambah.push(marker);
        });

        klaster.removeLayers(buang);
        klaster.addLayers(tambah);
    }

    async function muat() {
        kontrol?.abort();
        kontrol = new AbortController();

        // west,south,east,north = urutan [lng, lat] seperti GeoJSON
        const bbox = map.getBounds().toBBoxString();

        document.getElementById('bbox').textContent =
            'bbox: ' + bbox.split(',').map((n) => Number(n).toFixed(4)).join(', ');

        try {
            const data = await Peta.ambilData({
                jenjang: document.getElementById('filter-jenjang').value,
                status: document.getElementById('filter-status').value,
                bbox,
            }, kontrol.signal);

            permintaan += 1;

            sinkron(data.features);

            document.getElementById('jumlah').textContent =
                `${data.features.length} sekolah di area ini`
                + (data.truncated ? ' (dibatasi, perbesar peta)' : '')
                + ` | permintaan ke-${permintaan}`;
        } catch (e) {
            if (e.name === 'AbortError') return;

            document.getElementById('jumlah').textContent = 'Gagal memuat data';
        }
    }

    // Muat ulang setelah peta berhenti digeser atau di-zoom
    map.on('moveend', () => {
        clearTimeout(tunda);
        tunda = setTimeout(muat, 400);
    });

    document.getElementById('filter-jenjang').addEventListener('change', muat);
    document.getElementById('filter-status').addEventListener('change', muat);

    muat();
</script>
@endpush