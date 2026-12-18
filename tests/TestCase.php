<?php

namespace Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('mapel_fase')) {
            Schema::create('mapel_fase', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('mapel_id');
                $table->string('fase');
                $table->string('kategori');
                $table->unsignedSmallInteger('urutan')->default(0);
                $table->decimal('kktp', 5, 2)->default(75);
                $table->unique(['mapel_id', 'fase']);
            });
        }

        if (! Schema::hasTable('siswa_mapel')) {
            Schema::create('siswa_mapel', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('siswa_id');
                $table->unsignedBigInteger('mapel_id');
                $table->unsignedBigInteger('tahun_ajaran_id');
                $table->boolean('diampu_ganjil')->default(false);
                $table->boolean('diampu_genap')->default(false);
                $table->timestamps();
                $table->unique(['siswa_id', 'mapel_id', 'tahun_ajaran_id']);
            });
        }
    }
}
