{{-- Shared report body for the admin print preview and student PDF downloads. --}}
@php
    $blnIndo = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tgi = function ($val) use ($blnIndo) {
        if (!$val || $val === '-') {
            return '-';
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string) $val, $m)) {
            return str_pad((string) (int) $m[3], 2, '0', STR_PAD_LEFT).' '.($blnIndo[(int) $m[2]] ?? '').' '.$m[1];
        }

        return $val;
    };
    $v = static fn ($val) => filled($val) && $val !== '-' ? trim((string) $val) : '-';
    $rapor = $rapor ?? [];
    $identitas = $rapor['identitas'] ?? [];
    $kelasNama = $identitas['kelas'] ?? $riwayatKelas?->kelas?->nama ?? $siswa->kelas_aktif ?? '-';
    $tingkat = $identitas['tingkat'] ?? \App\Support\Semester::tingkatDariNamaKelas($kelasNama) ?? 'X';
    $isXII = strtoupper($tingkat) === 'XII';
    $nomorSemester = static fn (string $semester): int => \App\Support\Semester::nomor($tingkat, $semester);
    $namaSekolahKelulusan = 'SMA NEGERI 1 REJOSO';
    $semList = isset($slotSemesters)
        ? $slotSemesters
        : (($filterSem && $filterSem !== 'Semua') ? [$filterSem] : ['Ganjil', 'Genap']);
    $semesterData = $rapor['semester'] ?? [];
    $kelompokMapel = $rapor['kelompok_mapel'] ?? [];
    $jumlahBelumDiinput = (int) ($rapor['jumlah_mapel_belum_diinput'] ?? 0);
    $daftarBelumDiinput = $rapor['daftar_mapel_belum_diinput'] ?? [];
    $emptySemesters = $emptySemesters ?? [];
    $isEmptySlot = count($semList) > 0 && count(array_intersect($semList, $emptySemesters)) === count($semList);
@endphp

<div class="{{ !empty($adminPreview) ? 'academic-report-preview' : 'pg' }} dc capaian">
    <div class="capaian-title">
        II. LAPORAN HASIL CAPAIAN PEMBELAJARAN
        <span>PESERTA DIDIK TAHUN AJARAN {{ $taNama }}</span>
    </div>

    <div class="capaian-fh">A. IDENTITAS PESERTA DIDIK</div>
    <div class="fr"><span></span><span>Nama Peserta Didik</span><span class="c">:</span><span class="v">{{ $v($identitas['nama'] ?? $siswa->nama_lengkap) }}</span></div>
    <div class="fr"><span></span><span>NIS</span><span class="c">:</span><span class="v">{{ $v($identitas['nis'] ?? $siswa->nomor_induk) }}</span></div>
    <div class="fr"><span></span><span>NISN</span><span class="c">:</span><span class="v">{{ $v($identitas['nisn'] ?? $siswa->nisn) }}</span></div>
    @foreach($rapor['peringatan'] ?? [] as $warning)
        <div class="rapor-missing">{{ $warning }}</div>
    @endforeach

    @if($optNilai)
        <div class="capaian-fh">B. INTRAKURIKULER</div>
        @if($jumlahBelumDiinput > 0)
            <div class="rapor-missing">
                {{ $jumlahBelumDiinput }} mapel belum memiliki nilai: {{ implode(', ', $daftarBelumDiinput) }}.
                Silakan hubungi admin sekolah.
            </div>
        @endif
        <table class="lt lt-intra academic-report-table">
            <thead>
                <tr>
                    <th rowspan="2" style="width:28px">No</th>
                    <th rowspan="2">Mata Pelajaran</th>
                    <th rowspan="2" style="width:48px">KKTP</th>
                    <th colspan="{{ count($semList) }}">Kelas {{ $kelasNama }}</th>
                </tr>
                <tr>
                    @foreach($semList as $sm)
                        <th style="width:76px">Semester {{ $nomorSemester($sm) }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($kelompokMapel as $groupName => $mapelGroup)
                    @if(count($mapelGroup) > 0)
                        <tr class="gh">
                            <td colspan="{{ 3 + count($semList) }}">{{ $groupName }}</td>
                        </tr>
                        @foreach($mapelGroup as $idx => $mapel)
                            <tr @if(($idx + 1) % 2 === 0) class="alt" @endif>
                                <td>{{ $idx + 1 }}</td>
                                <td class="l">{{ $mapel['nama'] }}</td>
                                <td>{{ rtrim(rtrim(number_format((float) $mapel['kktp'], 2, '.', ''), '0'), '.') }}</td>
                                @foreach($semList as $sm)
                                    @php
                                        $cell = $mapel['semester'][$sm] ?? ['status' => 'tidak_diampu', 'tampilan' => 'X'];
                                    @endphp
                                    <td>
                                        @if($cell['status'] === 'belum_diinput')
                                            <span class="nilai-belum-diinput">Belum diinput</span>
                                        @else
                                            {{ $cell['tampilan'] }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    @endif
                @endforeach

                <tr class="summary-row">
                    <td colspan="3"><b>Rata-rata</b></td>
                    @foreach($semList as $sm)
                        @php
                            $rataRata = $semesterData[$sm]['rata_rata_format'] ?? '-';
                        @endphp
                        <td>
                            <b>{{ $rataRata }}</b>
                            @if(!empty($semesterData[$sm]['belum_lengkap']))
                                <span class="rapor-incomplete">belum lengkap</span>
                            @endif
                        </td>
                    @endforeach
                </tr>
            </tbody>
        </table>
        <div class="capaian-ket">X : Tidak diajarkan pada semester tersebut.</div>
    @endif

    @if($optHadir)
        <div class="capaian-fh">C. KOKURIKULER</div>
        <table class="lt kk-table">
            <thead>
                <tr>
                    <th style="width:28px">No</th>
                    <th>Deskripsi Nilai Kokurikuler</th>
                    <th style="width:105px">Semester</th>
                </tr>
            </thead>
            <tbody>
                @foreach($semList as $sm)
                    <tr @if($loop->odd) class="alt" @endif>
                        <td class="kk-no">{{ $nomorSemester($sm) }}</td>
                        <td class="l kk-desc">{{ in_array($sm, $emptySemesters, true) ? '-' : ($semesterData[$sm]['kokurikuler'] ?? 'Terlaksana dengan baik sesuai dengan Projek Penguatan Profil Pelajar Pancasila (P5).') }}</td>
                        <td>Semester {{ $nomorSemester($sm) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if($optEkskul)
        <div class="capaian-fh">D. EKSTRAKURIKULER</div>
        <table class="lt lt-blue-head">
            <thead>
                <tr>
                    <th style="width:28px">No</th>
                    <th>Ekstrakurikuler</th>
                    @foreach($semList as $sm)
                        <th style="width:105px">Semester {{ $nomorSemester($sm) }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @php
                    $ekskulRows = $rapor['ekskul'] ?? [];
                @endphp
                @for($i = 0; $i < max(3, count($ekskulRows)); $i++)
                    @php
                        $ek = $ekskulRows[$i] ?? null;
                    @endphp
                    <tr @if($i % 2 === 1) class="alt" @endif>
                        <td>{{ $ek ? $i + 1 : '' }}</td>
                        <td class="l">{{ $ek['nama'] ?? '' }}</td>
                        @foreach($semList as $sm)
                            <td>{{ $ek['nilai'][$sm] ?? '' }}</td>
                        @endforeach
                    </tr>
                @endfor
            </tbody>
        </table>
    @endif

    @if($optHadir)
        <div class="capaian-fh">E. KETIDAKHADIRAN</div>
        <table class="lt lt-blue-head">
            <thead>
                <tr>
                    <th style="width:28px">No</th>
                    <th>Keterangan</th>
                    @foreach($semList as $sm)
                        <th style="width:105px">Semester {{ $nomorSemester($sm) }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach(['sakit' => 'Sakit', 'izin' => 'Izin', 'alpa' => 'Alpha'] as $field => $label)
                    <tr @if($loop->odd) class="alt" @endif>
                        <td>{{ $loop->iteration }}</td>
                        <td class="l">{{ $label }}</td>
                        @foreach($semList as $sm)
                            <td>{{ in_array($sm, $emptySemesters, true) ? '-' : (int) ($semesterData[$sm]['kehadiran'][$field] ?? 0).' hari' }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if($optNaik)
        @php
            $keputusan = $riwayatKelas?->keputusan_kenaikan;
            $pilihanKenaikan = in_array(strtoupper((string) $keputusan), ['LULUS', 'TIDAK LULUS'], true)
                ? ['LULUS', 'TIDAK LULUS']
                : ['NAIK', 'TIDAK NAIK'];
            $kelasTujuan = $kelasTujuanNama ?? '-';
            $tglKeputusan = $riwayatKelas?->tanggal_keputusan_kenaikan;
            $namaKepsek = $sekolah->nama_kepala_sekolah ?? '-';
            $nipKepsek = $sekolah->nip_kepala_sekolah ?? '-';
            $namaWali = $waliKelasNama ?? '..................................';
            $nipWali = $waliKelasNip ?? '';
        @endphp
        <div class="capaian-fh">F. KENAIKAN KELAS</div>
        <div class="kenaikan-keputusan"><b>Keputusan :</b></div>
        <table class="kenaikan-table">
            <tr>
                <td class="kl">Berdasarkan Hasil Belajar Semester I dan II,</td>
                <td class="kv">Tahun Ajaran {{ $taNama }}</td>
            </tr>
            <tr>
                <td class="kl">Peserta Didik ditetapkan :</td>
                <td class="kv">
                    @if($isEmptySlot || !filled($keputusan))
                        -
                    @else
                        @foreach($pilihanKenaikan as $idx => $pk)
                            @if(strtoupper((string) $keputusan) === $pk)
                                <b>{{ $pk }}</b>
                            @else
                                <s>{{ $pk }}</s>
                            @endif
                            @if($idx < count($pilihanKenaikan) - 1) / @endif
                        @endforeach
                    @endif
                </td>
            </tr>
            <tr>
                <td class="kl">Dari :</td>
                <td class="kv"><b>{{ $isXII ? $namaSekolahKelulusan : $kelasNama.' ke '.$kelasTujuan }}</b></td>
            </tr>
            <tr>
                <td class="kl">Tanggal :</td>
                <td class="kv"><b>{{ $tgi($tglKeputusan) }}</b></td>
            </tr>
        </table>
        <div class="ttd {{ $isXII ? 'ttd-dual' : 'ttd-single' }}">
            @if($isXII)
                <div class="ttd-left">
                    <div class="ttd-title">Mengetahui,<br>Kepala Sekolah,</div>
                    <div class="ttd-name">{{ $namaKepsek }}</div>
                    <div class="ttd-nip">NIP. {{ $nipKepsek }}</div>
                </div>
            @endif
            <div class="ttd-right">
                <div class="ttd-title">@if($isXII)&nbsp;<br>@endif Wali Kelas,</div>
                <div class="ttd-name">{{ $namaWali }}</div>
                @if($nipWali)<div class="ttd-nip">NIP. {{ $nipWali }}</div>@endif
            </div>
        </div>
    @endif
</div>
