<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Alternatif extends Model
{
    protected $fillable = ['nik', 'nama', 'alamat'];

    public function penilaians(): HasMany
    {
        return $this->hasMany(Penilaian::class);
    }
}