@php
    $npsn = (string) (($sekolah->npsn ?? null) ?: '20538396');
    $npsnChars = str_split($npsn);
    $angkatan = (int) ($angkatan ?: 2023);
    $tahunLulus = $angkatan + 3;
    $namaSekolahSetting = trim((string) ($sekolah->nama ?? ''));
    $namaSekolah = str_contains(strtolower($namaSekolahSetting), 'contoh') || $namaSekolahSetting === ''
        ? 'SMA NEGERI 1 REJOSO NGANJUK'
        : strtoupper($namaSekolahSetting);
    $alamat = ($sekolah->alamat ?? null) ?: 'Jalan Yos Sudarso';
    $kelurahan = ($sekolah->desa ?? null) ?: (($sekolah->kelurahan ?? null) ?: 'Sidokare');
    $kecamatan = ($sekolah->kecamatan ?? null) ?: 'Rejoso';
    $kabupaten = ($sekolah->kabupaten ?? null) ?: 'Nganjuk';
    $provinsi = ($sekolah->provinsi ?? null) ?: 'Jawa Timur';

    $coverImageUri = static function (string $path, string $mimeType): string {
        $paths = [public_path($path)];
        $documentRoot = (string) ($_SERVER['DOCUMENT_ROOT'] ?? '');
        if ($documentRoot !== '') {
            $paths[] = rtrim($documentRoot, '/\\').DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path);
        }

        foreach ($paths as $imagePath) {
            if (is_file($imagePath) && is_readable($imagePath)) {
                return 'data:'.$mimeType.';base64,'.base64_encode((string) file_get_contents($imagePath));
            }
        }

        return asset($path);
    };

    $borderUri = $coverImageUri('images/cover-border-gold.png', 'image/png');
    $logoUri = $coverImageUri('images/tut-wuri-handayani.jpg', 'image/jpeg');
@endphp
<div class="pg dc cv cv-dynamic">
    <img class="cv-ornament-frame" src="{{ $borderUri }}" alt="">

    <div class="cv-inner">
        <div class="cv-top">
            <div class="cvt">
                <div class="cvt-left">
                    <b>NOMOR POKOK SEKOLAH NASIONAL</b>
                    <div class="npsn">
                        @foreach($npsnChars as $c)<i>{{ $c }}</i>@endforeach
                    </div>
                </div>
                <div class="cvt-right">
                    <b>KELAS {{ $kelasNama ?? '-' }}</b>
                </div>
            </div>
        </div>

        <div class="cv-center">
            <div class="cv-crest">
                <img src="{{ $logoUri }}" alt="Logo Tut Wuri Handayani">
            </div>
            <div class="cvh">
                BUKU INDUK REGISTER PESERTA DIDIK<br>
                TAHUN ANGKATAN {{ $angkatan 
            
            
            
            
            
            
            
            
            
            
            }}<br>
            
                TAHUN LULUS {{ $tahunLulus }}
            </div>
            <div class="cvs">{{ $namaSekolah }}</div>
        </div>

        <div class="cv-bottom">
            <div class="cva-outer">
                <div class="cva">
                    <span class="cva-corner cva-tl"></span>
                    <span class="cva-corner cva-tr"></span>
                    <span class="cva-corner cva-bl"></span>
                    <span class="cva-corner cva-br"></span>
                    <table class="cva-table">
                        <tr><td>Alamat</td><td>:</td><td>{{ $alamat }}</td></tr>
                        <tr><td>Kelurahan</td><td>:</td><td>{{ $kelurahan ?: 'Sidokare' }}</td></tr>
                        <tr><td>Kecamatan</td><td>:</td><td>{{ $kecamatan }}</td></tr>
                        <tr><td>Kab/Kota</td><td>:</td><td>{{ $kabupaten }}</td></tr>
                        <tr><td>Provinsi</td><td>:</td><td>{{ $provinsi }}</td></tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
