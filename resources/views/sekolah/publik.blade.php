@extends('layouts.app')
@section('title', $sekolah->nama)

@section('content')
<div class="bg-white rounded shadow p-6 max-w-3xl">
    <div class="flex items-center gap-4 mb-4">
        @if ($profil?->logoUrl())
            <img src="{{ $profil->logoUrl() }}" alt="Logo {{ $sekolah->nama }}" class="h-20">
        @endif
        <div>
            <h1 class="text-2xl font-bold">{{ $sekolah->nama }}</h1>
            <p class="text-gray-600">NPSN {{ $sekolah->npsn }} - {{ $sekolah->jenjang }} {{ $sekolah->status }}</p>
        </div>
    </div>

    <table class="w-full text-sm mb-4">
        @php
            $baris = [
                'Alamat'        => $sekolah->alamat . ', ' . $sekolah->kecamatan,
                'Telepon'       => $sekolah->telepon,
                'Kepala Sekolah'=> $profil?->kepala_sekolah,
                'Akreditasi'    => $profil?->akreditasi,
                'Tahun Berdiri' => $profil?->tahun_berdiri,
                'Jumlah Siswa'  => $profil?->jumlah_siswa,
                'Jumlah Guru'   => $profil?->jumlah_guru,
            ];
        @endphp
        @foreach ($baris as $label => $nilai)
            <tr class="border-t">
                <td class="py-2 pr-4 font-medium w-40">{{ $label }}</td>
                <td class="py-2">{{ $nilai ?? '-' }}</td>
            </tr>
        @endforeach
    </table>

    @if ($profil?->deskripsi)
        <p class="whitespace-pre-line mb-4">{{ $profil->deskripsi }}</p>
    @endif

    <div id="peta-mini" class="w-full rounded" style="height: 280px"></div>
    <a href="{{ url('/') }}" class="inline-block mt-4 text-blue-700">&larr; Kembali ke peta publik</a>
</div>
@endsection

@push('scripts')
<script>
    const lat = @json((float) $sekolah->latitude);
    const lng = @json((float) $sekolah->longitude);

    const peta = L.map('peta-mini').setView([lat, lng], 16);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(peta);
    L.marker([lat, lng]).addTo(peta);
</script>
@endpush