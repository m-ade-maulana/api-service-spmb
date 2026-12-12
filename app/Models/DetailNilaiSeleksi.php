<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailNilaiSeleksi extends Model
{
    protected $table = 'detail_nilai_seleksi';

    protected $fillable = [
        'hasil_seleksi_id',
        'komponen',
        'nilai',
        'bobot',
        'nilai_terbobot',
    ];

    protected function casts(): array
    {
        return [
            'nilai' => 'decimal:2',
            'bobot' => 'decimal:2',
            'nilai_terbobot' => 'decimal:2',
        ];
    }

    public function hasilSeleksi(): BelongsTo
    {
        return $this->belongsTo(
            HasilSeleksi::class,
            'hasil_seleksi_id'
        );
    }
}
