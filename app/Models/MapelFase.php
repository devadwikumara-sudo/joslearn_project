<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MapelFase extends Model
{
    public $timestamps = false;

    protected $table = 'mapel_fase';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['kktp' => 'decimal:2'];
    }

    public function mapel(): BelongsTo
    {
        return $this->belongsTo(SekolahMapel::class, 'mapel_id');
    }
}
