@extends('layouts.public')
@section('title', 'Cek Lokasi')

@section('content')
<div class="toolbar">
    <button type="button" id="lokasi-saya">Lokasi saya</button>
    <span>
        Klik di mana saja pada peta, atau pakai tombol Lokasi saya, untuk
        melihat alamat, jangkauan 1 km, dan sekolah terdekat.
    </span>
</div>

<div id="peta" class="peta"></div>

<div id="hasil" class="panel"
     style="top: 64px; right: 12px; width: 320px; max-height: 70%;
            overflow: auto; display: none;"></div>
@endsection

@push('scripts')
<script>
    const RADIUS_KM = 1; // radius analisis jangkauan

    const map = Peta.buat('peta');
    const lapisan = L.layerGroup().addTo(map);
    const panel = document.getElementById('hasil');
    const tombolLokasi = document.getElementById('lokasi-saya');

    let semua = [];
    let terakhir = 0;

    Peta.ambilSekolah().then((fitur) => { semua = fitur; });

    // Seluruh sekolah beserta jaraknya dari sebuah titik [lat, lng], terdekat dulu
    function urutkanJarak(titik) {
        return semua
            .map((f) => ({ fitur: f, jarak: Peta.jarakKm(titik, Peta.latlng(f)) }))
            .sort((a, b) => a.jarak - b.jarak);
    }

    async function ambilAlamat(lat, lng) {
        const url = 'https://nominatim.openstreetmap.org/reverse'
            + '?format=jsonv2&addressdetails=1&accept-language=id'
            + `&lat=${lat}&lon=${lng}`;

        const respon = await fetch(url);
        if (!respon.ok) throw new Error('HTTP ' + respon.status);

        return respon.json();
    }

    function pesan(teks) {
        panel.style.display = 'block';
        panel.textContent = teks;
    }

    // Memeriksa satu titik. Mengembalikan false bila ditolak oleh batas waktu.
    async function periksa(lat, lng, { catatan = '', sesuaikan = false } = {}) {
        // Kebijakan Nominatim: maksimal 1 permintaan per detik
        const sekarang = Date.now();
        if (sekarang - terakhir < 1200) return false;
        terakhir = sekarang;

        const titik = [lat, lng];

        lapisan.clearLayers();

        L.circleMarker(titik, {
            radius: 9, color: '#fff', weight: 3,
            fillColor: '#ef4444', fillOpacity: 1,
        }).addTo(lapisan);

        // Analisis jangkauan: lingkaran radius 1 km dan sekolah di dalamnya
        const lingkaran = L.circle(titik, {
            radius: RADIUS_KM * 1000,
            color: '#16a34a', weight: 2, fillOpacity: 0.08,
        }).addTo(lapisan);

        const urut = urutkanJarak(titik);
        const dekat = urut.slice(0, 3);
        let dalam;
try {
    const r = await fetch('/data/sekolah-sekitar?lat=' + lat + '&lng=' + lng + '&radius=' + (RADIUS_KM * 1000));
    if (!r.ok) throw new Error('HTTP ' + r.status);
    const npsnDalam = new Set((await r.json()).map((x) => String(x.npsn)));
    dalam = urut.filter((d) => npsnDalam.has(String(d.fitur.properties.npsn)));
} catch (e) {
    dalam = urut.filter((d) => d.jarak <= RADIUS_KM); // cadangan: Haversine
}

        dalam.forEach((d) => {
            L.circleMarker(Peta.latlng(d.fitur), {
                radius: 6, color: '#16a34a', weight: 2,
                fillColor: '#4ade80', fillOpacity: 0.9,
            }).bindTooltip(Peta.esc(d.fitur.properties.nama)).addTo(lapisan);
        });

        dekat.forEach((d) => {
            L.polyline([titik, Peta.latlng(d.fitur)], {
                color: '#2563eb', weight: 2, dashArray: '6 6',
            }).addTo(lapisan);
        });

        if (sesuaikan) {
            const batas = lingkaran.getBounds();
            dekat.forEach((d) => batas.extend(Peta.latlng(d.fitur)));
            map.fitBounds(batas.pad(0.1), { maxZoom: 16 });
        }

        panel.style.display = 'block';
        panel.textContent = 'Mencari alamat...';

        let bagianAlamat = '<em>Alamat tidak dapat dimuat.</em>';

        try {
            const data = await ambilAlamat(lat, lng);
            const a = data.address || {};

            const baris = [
                ['Jalan', a.road],
                ['Kelurahan/Desa', a.suburb || a.neighbourhood || a.village],
                ['Kota/Kabupaten', a.city || a.town || a.municipality || a.county],
                ['Provinsi', a.state],
                ['Kode pos', a.postcode],
            ].map(([k, v]) => `
                <tr>
                    <td style="padding: 2px 8px 2px 0; color: #6b7280;">${k}</td>
                    <td>${Peta.esc(v) || '-'}</td>
                </tr>`).join('');

            bagianAlamat = `
                <p style="margin: 6px 0;">${Peta.esc(data.display_name || '-')}</p>
                <table style="font-size: 13px;">${baris}</table>`;
        } catch (err) {
            console.error(err);
        }

        const rincian = ['SD', 'SMP', 'SMA', 'SMK']
            .map((j) => `${j}: ${dalam.filter((d) => d.fitur.properties.jenjang === j).length}`)
            .join(' | ');

        const daftar = dekat.map((d) => `
            <li data-npsn="${Peta.esc(d.fitur.properties.npsn)}"
                style="padding: 6px 0; border-top: 1px solid #e5e7eb; cursor: pointer;">
                <strong>${Peta.esc(d.fitur.properties.nama)}</strong><br>
                <small>${d.jarak.toFixed(2)} km (garis lurus)</small>
            </li>`).join('');

        panel.innerHTML = `
            <strong>Koordinat</strong>
            <div style="font-family: monospace;">${lat.toFixed(6)}, ${lng.toFixed(6)}</div>
            ${catatan ? `<small style="color: #6b7280;">${Peta.esc(catatan)}</small>` : ''}
            <strong style="display: block; margin-top: 8px;">Alamat</strong>
            ${bagianAlamat}
            <strong style="display: block; margin-top: 8px;">
                Jangkauan ${RADIUS_KM} km
            </strong>
            <div id="jumlah-jangkauan">
                <span style="font-size: 20px; font-weight: 600;">${dalam.length}</span>
                sekolah dalam radius ${RADIUS_KM} km
            </div>
            <small style="color: #6b7280;">${rincian}</small>
            <strong style="display: block; margin-top: 8px;">Sekolah terdekat</strong>
            <ul style="list-style: none; margin: 4px 0 0; padding: 0;">${daftar}</ul>`;

        return true;
    }

    map.on('click', (e) => periksa(e.latlng.lat, e.latlng.lng));

    // Tombol Lokasi saya: posisi dari browser, lalu diperiksa seperti klik peta
    tombolLokasi.addEventListener('click', () => {
        if (!('geolocation' in navigator)) {
            pesan('Peramban ini tidak mendukung geolokasi.');
            return;
        }

        if (semua.length === 0) {
            pesan('Data sekolah belum selesai dimuat. Coba lagi sebentar.');
            return;
        }

        tombolLokasi.disabled = true;
        tombolLokasi.textContent = 'Mencari posisi...';

        const selesai = () => {
            tombolLokasi.disabled = false;
            tombolLokasi.textContent = 'Lokasi saya';
        };

        navigator.geolocation.getCurrentPosition(
            async (pos) => {
                const { latitude, longitude, accuracy } = pos.coords;

                const jalan = await periksa(latitude, longitude, {
                    sesuaikan: true,
                    catatan: `Posisi Anda (akurasi sekitar ${Math.round(accuracy)} m)`,
                });

                if (!jalan) pesan('Tunggu sebentar, lalu klik Lokasi saya lagi.');
                selesai();
            },
            (err) => {
                const alasan = {
                    1: 'Izin lokasi ditolak. Izinkan akses lokasi pada peramban.',
                    2: 'Posisi tidak dapat ditentukan.',
                    3: 'Waktu pencarian posisi habis. Coba lagi.',
                };
                pesan(alasan[err.code] || 'Posisi tidak dapat diambil.');
                selesai();
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
        );
    });

    // Klik pada daftar sekolah terdekat: terbang ke sekolah tersebut
    panel.addEventListener('click', (e) => {
        const li = e.target.closest('[data-npsn]');
        if (!li) return;

        const f = semua.find((x) => x.properties.npsn === li.dataset.npsn);

        if (f) {
            L.popup().setLatLng(Peta.latlng(f)).setContent(Peta.popup(f)).openOn(map);
            map.flyTo(Peta.latlng(f), 17);
        }
    });
</script>
@endpush