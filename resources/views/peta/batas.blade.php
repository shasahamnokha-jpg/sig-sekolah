@extends('layouts.public')
@section('title', 'Batas Kecamatan')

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

    <span id="jumlah"></span>
</div>

<div id="peta" class="peta"></div>

<div class="panel" style="right: 12px; bottom: 24px; font-size: 13px;">
    <strong>Jumlah sekolah</strong>
    <div><span style="color: #dc2626;">&#9632;</span> Terbanyak</div>
    <div><span style="color: #ea580c;">&#9632;</span> Banyak</div>
    <div><span style="color: #f59e0b;">&#9632;</span> Sedang</div>
    <div><span style="color: #3b82f6;">&#9632;</span> Sedikit</div>
    <div><span style="color: #9ca3af;">&#9632;</span> Tidak ada sekolah</div>
    <small style="color: #6b7280;">Relatif terhadap kecamatan terbanyak</small>
</div>
@endsection

@push('scripts')
<script>
    // Berkas batas kecamatan resmi, disimpan di public/data/
    const URL_BATAS = "{{ asset('data/batas-kecamatan.geojson') }}";

    // Nama atribut yang memuat nama kecamatan. Berbeda antarsumber data;
    // buka berkas GeoJSON dan lihat bagian "properties" untuk memastikan.
    const KUNCI_NAMA = [
        'WADMKC', 'NAMOBJ', 'nm_kecamatan', 'nama_kecamatan',
        'KECAMATAN', 'kecamatan', 'NAME_3', 'nama', 'name',
    ];

    const map = Peta.buat('peta');
    let lapisan = null;
    let batas = null; // isi berkas GeoJSON, dimuat sekali

    // "Banjarmasin Utara", "KEC. UTARA", dan "utara" dianggap sama
    function normal(teks) {
        return String(teks ?? '').toLowerCase()
            .replace(/kecamatan|kec\.|kota|banjarmasin/g, '')
            .replace(/[^a-z]/g, '');
    }

        // Memakai atribut pertama yang isinya bukan kosong. Banyak berkas resmi
    // mengisi atribut yang tidak terpakai dengan satu spasi, maka isinya di-trim.
    function namaKecamatan(properti) {
        for (const kunci of KUNCI_NAMA) {
            const nilai = String(properti[kunci] ?? '').trim();

            if (nilai) return nilai;
        }

        return '';
    }
    
    function warna(rasio) {
        if (rasio >= 0.8) return '#dc2626';
        if (rasio >= 0.6) return '#ea580c';
        if (rasio >= 0.4) return '#f59e0b';
        return '#3b82f6';
    }

    function pesan(teks) {
        document.getElementById('jumlah').textContent = teks;
    }

    async function muat() {
        const jenjang = document.getElementById('filter-jenjang').value;

        if (!batas) {
            try {
                const respon = await fetch(URL_BATAS);
                if (!respon.ok) throw new Error('HTTP ' + respon.status);
                batas = await respon.json();
            } catch (e) {
                console.error(e);
                pesan('Berkas public/data/batas-kecamatan.geojson belum ada atau tidak valid.');
                return;
            }
        }

        // Jumlah sekolah dan siswa per kecamatan, dihitung dari data sekolah
        const fitur = await Peta.ambilSekolah(jenjang);
        const hitung = new Map();

        fitur.forEach((f) => {
            const kunci = normal(f.properties.kecamatan);
            const d = hitung.get(kunci) ?? { sekolah: 0, siswa: 0 };
            d.sekolah += 1;
            d.siswa += f.properties.jumlah_siswa ?? 0;
            hitung.set(kunci, d);
        });

        const maks = Math.max(1, ...[...hitung.values()].map((d) => d.sekolah));
        const dataWilayah = (f) =>
            hitung.get(normal(namaKecamatan(f.properties))) ?? { sekolah: 0, siswa: 0 };

        if (lapisan) {
            map.removeLayer(lapisan);
        }

        lapisan = L.geoJSON(batas, {
            style: (f) => {
                const d = dataWilayah(f);
                const w = d.sekolah === 0 ? '#9ca3af' : warna(d.sekolah / maks);

                return { color: w, fillColor: w, fillOpacity: 0.35, weight: 2 };
            },
            onEachFeature: (f, layer) => {
                const nama = namaKecamatan(f.properties) || '(tanpa nama)';
                const d = dataWilayah(f);

                layer.bindTooltip(Peta.esc(nama), { sticky: true });
                layer.bindPopup(`
                    <strong>${Peta.esc(nama)}</strong><br>
                    Jumlah sekolah: ${d.sekolah}<br>
                    Jumlah siswa: ${d.siswa}
                `);
            },
        }).addTo(map);

        const cocok = batas.features.filter((f) => dataWilayah(f).sekolah > 0).length;

        pesan(`${batas.features.length} kecamatan, ${cocok} memiliki sekolah`);

        if (cocok === 0) {
            console.warn('Tidak ada nama kecamatan yang cocok. Periksa KUNCI_NAMA.');
        }

        // Bingkai peta hanya pada kecamatan yang memiliki sekolah, agar berkas
        // yang memuat wilayah lain tidak membuat peta terlalu jauh.
        const kotak = L.latLngBounds([]);
        lapisan.eachLayer((l) => {
            if (dataWilayah(l.feature).sekolah > 0) kotak.extend(l.getBounds());
        });

        map.fitBounds((kotak.isValid() ? kotak : lapisan.getBounds()).pad(0.1));
    }

    document.getElementById('filter-jenjang').addEventListener('change', muat);

    muat();
</script>
@endpush