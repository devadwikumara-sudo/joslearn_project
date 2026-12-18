<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiswaMapel extends Model
{
    protected $table = 'siswa_mapel';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'diampu_ganjil' => 'boolean',
            'diampu_genap' => 'boolean',
        ];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(SiswaBiodata::class, 'siswa_id');
    }

    public function mapel(): BelongsTo
    {
        return $this->belongsTo(SekolahMapel::class, 'mapel_id');
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(SekolahTahunAjaran::class, 'tahun_ajaran_id');
    }
}
