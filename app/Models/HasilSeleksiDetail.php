<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HasilSeleksiDetail extends Model
{
    protected $table = 'hasil_seleksi_detail';

    protected $fillable = [
        'hasil_seleksi_id',
        'jurusan_id',
        'urutan_pilihan',
        'nilai_akhir',
        'peringkat',
        'status',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'urutan_pilihan' => 'integer',
            'nilai_akhir' => 'decimal:2',
            'peringkat' => 'integer',
        ];
    }

    public function hasilSeleksi(): BelongsTo
    {
        return $this->belongsTo(
            HasilSeleksi::class,
            'hasil_seleksi_id'
        );
    }

    public function jurusan(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class, 'jurusan_id');
    }
}
