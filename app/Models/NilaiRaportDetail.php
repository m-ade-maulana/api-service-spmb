<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NilaiRaportDetail extends Model
{
    protected $table = 'nilai_raport_detail';

    protected $fillable = [
        'nilai_raport_id',
        'mata_pelajaran',
        'semester',
        'nilai',
    ];

    protected function casts(): array
    {
        return [
            'semester' => 'integer',
            'nilai' => 'decimal:2',
        ];
    }

    public function nilaiRaport(): BelongsTo
    {
        return $this->belongsTo(NilaiRaport::class, 'nilai_raport_id');
    }
}
