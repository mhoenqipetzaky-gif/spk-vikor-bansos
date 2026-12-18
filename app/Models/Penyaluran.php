<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Penyaluran extends Model
{
    protected $fillable = [
        'alternatif_id',
        'periode',
        'nominal',
        'status',
        'tanggal_salur',
        'catatan',
    ];

    protected $casts = [
        'tanggal_salur' => 'datetime',
        'nominal' => 'decimal:2',
    ];

    public function alternatif(): BelongsTo
    {
        return $this->belongsTo(Alternatif::class);
    }
}