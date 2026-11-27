<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KrsDraft extends Model
{
    protected $table = 'krs_draft';

    protected $fillable = [
        'user_id',
        'mata_kuliah_id',
    ];

    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class);
    }
}