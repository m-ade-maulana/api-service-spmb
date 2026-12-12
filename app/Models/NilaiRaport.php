<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NilaiRaport extends Model
{
    protected $table = 'nilai_raport';

    protected $fillable = [
        'pengajuan_id',
        'nilai_bahasa_indonesia_1',
        'nilai_bahasa_indonesia_2',
        'nilai_bahasa_indonesia_3',
        'nilai_bahasa_indonesia_4',
        'nilai_bahasa_indonesia_5',
        'nilai_bahasa_inggris_1',
        'nilai_bahasa_inggris_2',
        'nilai_bahasa_inggris_3',
        'nilai_bahasa_inggris_4',
        'nilai_bahasa_inggris_5',
        'nilai_matematika_1',
        'nilai_matematika_2',
        'nilai_matematika_3',
        'nilai_matematika_4',
        'nilai_matematika_5',
    ];

    protected function casts(): array
    {
        return [
            'nilai_bahasa_indonesia_1' => 'decimal:2',
            'nilai_bahasa_indonesia_2' => 'decimal:2',
            'nilai_bahasa_indonesia_3' => 'decimal:2',
            'nilai_bahasa_indonesia_4' => 'decimal:2',
            'nilai_bahasa_indonesia_5' => 'decimal:2',
            'nilai_bahasa_inggris_1' => 'decimal:2',
            'nilai_bahasa_inggris_2' => 'decimal:2',
            'nilai_bahasa_inggris_3' => 'decimal:2',
            'nilai_bahasa_inggris_4' => 'decimal:2',
            'nilai_bahasa_inggris_5' => 'decimal:2',
            'nilai_matematika_1' => 'decimal:2',
            'nilai_matematika_2' => 'decimal:2',
            'nilai_matematika_3' => 'decimal:2',
            'nilai_matematika_4' => 'decimal:2',
            'nilai_matematika_5' => 'decimal:2',
        ];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(
            PengajuanPendaftaran::class,
            'pengajuan_id'
        );
    }

    public function nilaiRaportDetail(): HasMany
    {
        return $this->hasMany(NilaiRaportDetail::class, 'nilai_raport_id');
    }
}
