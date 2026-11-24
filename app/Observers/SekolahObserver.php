<?php

namespace App\Observers;

use App\Models\ActivityLog;
use App\Models\Sekolah;
use Illuminate\Support\Facades\Auth;

class SekolahObserver
{
    public function created(Sekolah $sekolah): void
    {
        $this->catat('dibuat', $sekolah);
    }

    public function updated(Sekolah $sekolah): void
    {
        $perubahan = collect($sekolah->getChanges())
            ->except('updated_at')
            ->map(fn ($baru, $kolom) => [
                'dari'     => $sekolah->getOriginal($kolom),
                'menjadi'  => $baru,
            ])
            ->all();

        if ($perubahan === []) {
            return;
        }

        $this->catat('diubah', $sekolah, $perubahan);
    }

    public function deleted(Sekolah $sekolah): void
    {
        $this->catat('dihapus', $sekolah);
    }

    private function catat(string $aksi, Sekolah $sekolah, ?array $perubahan = null): void
    {
        ActivityLog::create([
            'user_id'      => Auth::id(), // null bila dari seeder/tinker
            'aksi'         => $aksi,
            // baris sekolah sudah hilang saat "deleted", jadi tidak boleh dijadikan foreign key
            'sekolah_id'   => $aksi === 'dihapus' ? null : $sekolah->id,
            'sekolah_nama' => $sekolah->nama,
            'perubahan'    => $perubahan,
        ]);
    }
}