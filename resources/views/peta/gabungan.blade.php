@extends('layouts.public')
@section('title', 'Gabungan')

@push('styles')
<link rel="stylesheet"
      href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.css">
<link rel="stylesheet"
      href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.Default.css">
@endpush

@section('content')
<div class="toolbar">
    <span id="jumlah"></span>
    <span style="color: #6b7280;">
        Hidupkan atau matikan lapisan lewat kontrol di kanan atas peta.
    </span>
</div>

<div id="peta" class="peta"></div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet.markercluster@1.4.1/dist/leaflet.markercluster.js"></script>
<script src="https://unpkg.com/leaflet.heat@0.2.0/dist/leaflet-heat.js"></script>
<script>
    const map = Peta.buat('peta');

    // Tiga lapisan dibuat kosong terlebih dahulu, diisi setelah data tiba
    const lapMarker = L.layerGroup();

    const lapKlaster = L.markerClusterGroup({
        showCoverageOnHover: false,
        maxClusterRadius: 60,
        disableClusteringAtZoom: 17,
        chunkedLoading: true,
    });

    const lapPanas = L.heatLayer([], {
        radius: 30,
        blur: 25,
        maxZoom: 17,
        max: 1.0,
        gradient: {
            0.2: '#2563eb',
            0.4: '#06b6d4',
            0.6: '#84cc16',
            0.8: '#facc15',
            1.0: '#dc2626',
        },
    });

    // Kontrol lapisan: pertama = peta dasar (tidak ada), kedua = lapisan tambahan
    L.control.layers(null, {
        'Marker': lapMarker,
        'Klaster': lapKlaster,
        'Peta Panas': lapPanas,
    }, { collapsed: false }).addTo(map);

    lapKlaster.addTo(map); // lapisan yang hidup saat halaman dibuka

    // Marker tidak boleh dipakai bersama oleh dua lapisan, jadi dibuat dua kali
    const buatMarker = (f) => L.marker(Peta.latlng(f)).bindPopup(Peta.popup(f));

    Peta.ambilSekolah().then((fitur) => {
        fitur.forEach((f) => buatMarker(f).addTo(lapMarker));
        lapKlaster.addLayers(fitur.map(buatMarker));
        lapPanas.setLatLngs(fitur.map((f) => [...Peta.latlng(f), 0.35]));

        document.getElementById('jumlah').textContent =
            fitur.length + ' sekolah';

        if (fitur.length > 0) {
            map.fitBounds(L.latLngBounds(fitur.map(Peta.latlng)).pad(0.1));
        }
    }).catch(() => {
        document.getElementById('jumlah').textContent = 'Gagal memuat data';
    });
</script>
@endpush