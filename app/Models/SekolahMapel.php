<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SekolahMapel extends Model
{
    protected $table = 'sekolah_mapel';

    protected $guarded = ['id'];

    public function fase(): HasMany
    {
        return $this->hasMany(MapelFase::class, 'mapel_id');
    }
}
