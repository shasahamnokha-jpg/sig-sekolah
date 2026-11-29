<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Cache;

class Sekolah extends Model
{
    protected $fillable = [
        'npsn', 'nama', 'jenjang', 'status', 'alamat',
        'kecamatan', 'telepon', 'latitude', 'longitude',
    ];

    protected function casts(): array
    {
        return [
            'latitude'  => 'float',
            'longitude' => 'float',
        ];
    }

    // Menaikkan versi cache peta setiap data sekolah berubah
    protected static function booted(): void
    {
        static::saved(fn () => Cache::forever('peta.versi', (int) (microtime(true) * 1000)));
        static::deleted(fn () => Cache::forever('peta.versi', (int) (microtime(true) * 1000)));
    }

    public function profil(): HasOne
    {
        return $this->hasOne(ProfilSekolah::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}