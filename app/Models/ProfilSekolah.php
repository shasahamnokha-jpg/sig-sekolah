<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class ProfilSekolah extends Model
{
    protected $fillable = [
        'sekolah_id', 'kepala_sekolah', 'email', 'website',
        'tahun_berdiri', 'akreditasi', 'jumlah_siswa',
        'jumlah_guru', 'deskripsi', 'logo',
    ];

    // Menaikkan versi cache peta setiap profil sekolah berubah
    protected static function booted(): void
    {
        static::saved(fn () => Cache::forever('peta.versi', (int) (microtime(true) * 1000)));
        static::deleted(fn () => Cache::forever('peta.versi', (int) (microtime(true) * 1000)));
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function logoUrl(): ?string
    {
        return $this->logo ? asset('storage/' . $this->logo) : null;
    }
}