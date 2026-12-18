@php
    $academicHistories = $siswa->relationLoaded('riwayatKelasAkademik')
        ? $siswa->riwayatKelasAkademik
        : $siswa->riwayatKelas;
    $academicHistories = $academicHistories->sortBy('tahun_ajaran_id');
    $academicHistoryByGrade = $academicHistories->keyBy(fn ($history) =>
        $history->kelas?->tingkat ?? \App\Support\Semester::tingkatDariNamaKelas($history->kelas?->nama ?? '')
    );
    $academicManagePermissions = $academicManagePermissions ?? [];
    $canManageAcademicRecords = $canManageAcademicRecords ?? false;
    $academicMapelOptions = $academicMapelOptions ?? collect();
    $academicElectiveOptions = $academicElectiveOptions ?? collect();
    $academicYearOptions = $academicYearOptions ?? collect();
    $academicClassOptions = $academicClassOptions ?? collect();
    $academicRaporByHistory = $academicRaporByHistory ?? collect();
    $academicGrades = ['X', 'XI', 'XII'];
    $academicTerms = ['Ganjil', 'Genap'];
@endphp

@pushOnce('styles')
<style>
    .academic-record-section{display:grid;gap:14px;padding:20px;border:1.5px solid var(--admin-border);border-radius:16px;background:#fff;box-shadow:var(--admin-shadow-sm)}
    .academic-record-section h4{margin:0;color:var(--admin-primary);font-size:14px;font-weight:700}
    .academic-record-table-wrap{overflow-x:auto}
    .academic-record-table{width:100%;border-collapse:collapse;font-size:12.5px}
    .academic-record-table th,.academic-record-table td{padding:10px 12px;border-bottom:1px solid #eef2f6;text-align:left;vertical-align:top}
    .academic-record-table th{background:#f8fafc;font-size:11.5px;font-weight:700;color:var(--admin-text-secondary);text-transform:uppercase;letter-spacing:0.04em}
    .academic-record-actions{display:flex;gap:5px;flex-wrap:wrap;margin-top:6px}
    .academic-record-actions form{margin:0}
    .academic-record-empty{margin:0;color:var(--mu);font-size:12px;font-style:italic}
    .academic-report-warning{margin:0 0 8px;padding:8px 10px;border:1px solid #fcd34d;border-radius:8px;background:#fffbeb;color:#92400e;font-size:12px}
    .academic-report-missing,.academic-record-section .rapor-missing{margin:0 0 8px;color:#92400e;font-size:12px;font-weight:600}
    .academic-report-table{width:100%;border-collapse:collapse;font-size:12px}
    .academic-report-table th,.academic-report-table td{padding:5px 7px;border:1px solid #e2e8f0;text-align:center}
    .academic-report-table th{background:#f8fafc}
    .academic-report-table .gh td,.academic-report-table .summary-row td{background:#e2e8f0;font-weight:700}
    .academic-report-table td:nth-child(2){text-align:left}
    .academic-report-preview{padding:0;border:0;color:#111827;font-size:12px;line-height:1.35}
    .academic-report-preview .capaian-title{margin:0 0 12px;font-size:14px;font-weight:800;line-height:1.4}
    .academic-report-preview .capaian-title span{display:block;margin-top:2px}
    .academic-report-preview .capaian-fh{margin:10px 0 4px;padding:4px 0;color:#111827;font-size:12px;font-weight:800}
    .academic-report-preview .fr{display:grid;grid-template-columns:16px 140px 10px 1fr;padding:2px 0}
    .academic-report-preview .lt{width:100%;margin:4px 0;border-collapse:collapse;font-size:12px}
    .academic-report-preview .lt th,.academic-report-preview .lt td{padding:4px 6px;border:1px solid #cbd5e1;text-align:center}
    .academic-report-preview .lt th{background:#f8fafc}
    .academic-report-preview .lt td.l{text-align:left}
    .academic-report-preview .lt .gh td,.academic-report-preview .lt .summary-row td{background:#e2e8f0;font-weight:700}
    .academic-report-preview .capaian-ket{margin-top:4px;font-size:11px}
    .academic-report-preview .kenaikan-table{width:100%;border-collapse:collapse}
    .academic-report-preview .kenaikan-table td{padding:5px;border:1px solid #cbd5e1}
    .academic-report-preview .kenaikan-table .kl{width:48%}
    .academic-report-preview .ttd{display:flex;justify-content:space-between;margin-top:16px}
    .academic-report-preview .ttd-left,.academic-report-preview .ttd-right{min-width:42%;text-align:center}
    .academic-report-preview .ttd-title{margin-bottom:36px}
    .academic-report-preview .ttd-name{font-weight:700;text-decoration:underline}
    .academic-report-missing-cell,.academic-record-section .nilai-belum-diinput{display:inline-block;padding:2px 4px;border-radius:4px;background:#fef3c7;color:#92400e;font-weight:700}
    .academic-record-section .rapor-incomplete{display:block;color:#92400e;font-size:10px;font-weight:700}
    .academic-elective-form{display:grid;gap:10px;padding:12px;border:1px solid #fcd34d;border-radius:10px;background:#fffbeb}
    .academic-elective-options{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:7px}
    .academic-elective-options label{display:flex;align-items:flex-start;gap:6px;color:#334155;font-size:12px}
    .academic-record-dialog{width:min(580px,calc(100% - 24px));max-height:90vh;padding:0;border:1.5px solid var(--admin-border);border-radius:18px;background:#fff;color:var(--admin-text);box-shadow:0 20px 40px -10px rgba(9,24,43,0.4)}
    .academic-record-dialog::backdrop{background:rgba(9,24,43,0.65);backdrop-filter:blur(6px)}
    .academic-record-dialog form{display:grid;gap:14px;padding:22px}
    .academic-record-dialog h4{margin:0;color:var(--admin-text);font-size:16px;font-weight:700}
    .academic-record-dialog label{display:grid;gap:5px;font-size:12px;font-weight:700;color:var(--admin-text-secondary);text-transform:uppercase;letter-spacing:0.03em}
    .academic-record-dialog input,.academic-record-dialog select,.academic-record-dialog textarea{width:100%;padding:9px 12px;border:1.5px solid var(--admin-border);border-radius:9px;font:inherit;font-size:13.5px}
    .academic-record-dialog textarea{min-height:90px;resize:vertical}
    .academic-record-dialog [data-academic-fields][hidden]{display:none}
    .academic-record-dialog .academic-record-dialog-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:6px}
</style>
@endPushOnce

<div class="academic-records">
    <section class="academic-record-section">
        <h4>Nilai, Kehadiran, dan Ekstrakurikuler · 6 Slot Semester</h4>
        <div class="academic-record-table-wrap">
            <table class="academic-record-table">
                <thead>
                    <tr>
                        <th>Slot semester</th>
                        <th>Nilai</th>
                        <th>Kehadiran</th>
                        <th>Ekstrakurikuler</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($academicGrades as $slotGrade)
                        @php
                            $history = $academicHistoryByGrade->get($slotGrade);
                            $historyClass = $history?->kelas?->nama;
                            $permission = $history ? ($academicManagePermissions[$history->id] ?? []) : [];
                            $mapelOptions = $canManageAcademicRecords
                                ? $academicMapelOptions
                                : ($permission['mapel_options'] ?? collect());
                            $mapelIds = $canManageAcademicRecords
                                ? $mapelOptions->modelKeys()
                                : ($permission['nilai_mapel_ids'] ?? []);
                            $slotClassOptions = $academicClassOptions->filter(fn ($classOption) =>
                                ($classOption->tingkat ?? \App\Support\Semester::tingkatDariNamaKelas($classOption->nama)) === $slotGrade
                            );
                            $canCreateHistoryForSlot = $canManageAcademicRecords
                                && $history === null
                                && $academicHistories->count() < 3
                                && $academicYearOptions->isNotEmpty()
                                && $slotClassOptions->isNotEmpty();
                            $mapelPayload = $mapelOptions->map(fn ($mapel) => [
                                'id' => $mapel->id,
                                'label' => $mapel->nama.' ('.strtoupper($mapel->kode).')',
                            ])->values();
                        @endphp
                        @foreach($academicTerms as $term)
                            @php
                                $globalSemester = \App\Support\Semester::nomor($slotGrade, $term);
                                $termGrades = $history?->nilai?->where('semester', $term) ?? collect();
                                $termAttendance = $history?->kehadiran?->firstWhere('semester', $term);
                                $termActivities = $history?->ekskul?->where('semester', $term) ?? collect();
                                $recordValues = $history
                                    ? ['riwayat_kelas_id' => $history->id, 'semester' => $term]
                                    : ['semester' => $term, 'tingkat' => $slotGrade];
                                $valuesPayload = json_encode($recordValues, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
                            @endphp
                            <tr data-academic-slot="{{ $globalSemester }}">
                                <td>
                                    <b>Kelas {{ $slotGrade }} · Semester {{ $globalSemester }}</b><br>
                                    @if($history)
                                        {{ $history->tahunAjaran?->nama ?? 'Tahun ajaran tidak tersedia' }} · {{ $historyClass ?? 'Kelas belum ditetapkan' }}
                                    @else
                                        <span class="academic-record-empty">Riwayat kelas belum tersedia.</span>
                                    @endif
                                </td>
                                <td>
                                    @forelse($termGrades as $gradeRow)
                                        {{ $gradeRow->mapel?->nama ?? strtoupper($gradeRow->mapel?->kode ?? 'Mapel') }}: {{ $gradeRow->nilai_angka }}
                                        @if($canManageAcademicRecords || in_array((int) $gradeRow->mapel_id, $mapelIds, true))
                                            <div class="academic-record-actions">
                                                <button type="button" class="btn o" data-academic-open
                                                    data-type="nilai"
                                                    data-title="Ubah nilai"
                                                    data-update-url="{{ route('siswa.akademik.update', ['siswa' => $siswa->id, 'jenis' => 'nilai', 'record' => $gradeRow->id]) }}"
                                                    data-values="{{ json_encode(['riwayat_kelas_id' => $history->id, 'semester' => $term, 'mapel_id' => $gradeRow->mapel_id, 'nilai_angka' => $gradeRow->nilai_angka], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                                    data-mapel-options="{{ json_encode($mapelPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}">Ubah</button>
                                                <form method="POST" action="{{ route('siswa.akademik.destroy', ['siswa' => $siswa->id, 'jenis' => 'nilai', 'record' => $gradeRow->id]) }}" data-confirm="Hapus baris nilai ini?" data-confirm-title="Hapus nilai?" data-confirm-ok="Ya, hapus" data-confirm-variant="danger">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn x">Hapus</button>
                                                </form>
                                            </div>
                                        @endif
                                        <br>
                                    @empty
                                        <p class="academic-record-empty">Belum ada data</p>
                                    @endforelse
                                    @if($history && ($canManageAcademicRecords || $mapelIds !== []) && $mapelOptions->isNotEmpty())
                                        <button type="button" class="btn o" data-academic-open
                                            data-type="nilai"
                                            data-title="Tambah nilai"
                                            data-store-url="{{ route('siswa.akademik.store', ['siswa' => $siswa->id, 'jenis' => 'nilai']) }}"
                                            data-values="{{ $valuesPayload }}"
                                            data-mapel-options="{{ json_encode($mapelPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}">+ Nilai</button>
                                    @elseif($canCreateHistoryForSlot && $mapelOptions->isNotEmpty())
                                        <button type="button" class="btn o" data-academic-open data-history-required="true"
                                            data-type="nilai" data-title="Tambah nilai"
                                            data-store-url="{{ route('siswa.akademik.store', ['siswa' => $siswa->id, 'jenis' => 'nilai']) }}"
                                            data-values="{{ $valuesPayload }}"
                                            data-mapel-options="{{ json_encode($mapelPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}">+ Nilai</button>
                                    @endif
                                </td>
                                <td>
                                    @if($termAttendance)
                                        Sakit {{ $termAttendance->sakit }}, Izin {{ $termAttendance->izin }}, Alpa {{ $termAttendance->alpa }}
                                        @if($termAttendance->kokurikuler)
                                            <br>{{ $termAttendance->kokurikuler }}
                                        @endif
                                    @else
                                        <p class="academic-record-empty">Belum ada data</p>
                                    @endif
                                    @if($termAttendance && ($canManageAcademicRecords || ($permission['kehadiran'] ?? false)))
                                        <div class="academic-record-actions">
                                            <button type="button" class="btn o" data-academic-open
                                                data-type="kehadiran"
                                                data-title="Ubah kehadiran"
                                                data-update-url="{{ route('siswa.akademik.update', ['siswa' => $siswa->id, 'jenis' => 'kehadiran', 'record' => $termAttendance->id]) }}"
                                                data-values="{{ json_encode(['riwayat_kelas_id' => $history->id, 'semester' => $term, 'sakit' => $termAttendance->sakit, 'izin' => $termAttendance->izin, 'alpa' => $termAttendance->alpa, 'kokurikuler' => $termAttendance->kokurikuler], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}">Ubah</button>
                                            <form method="POST" action="{{ route('siswa.akademik.destroy', ['siswa' => $siswa->id, 'jenis' => 'kehadiran', 'record' => $termAttendance->id]) }}" data-confirm="Hapus baris kehadiran ini?" data-confirm-title="Hapus kehadiran?" data-confirm-ok="Ya, hapus" data-confirm-variant="danger">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn x">Hapus</button>
                                            </form>
                                        </div>
                                    @endif
                                    @if($history && ! $termAttendance && ($canManageAcademicRecords || ($permission['kehadiran'] ?? false)))
                                        <button type="button" class="btn o" data-academic-open
                                            data-type="kehadiran"
                                            data-title="Tambah kehadiran"
                                            data-store-url="{{ route('siswa.akademik.store', ['siswa' => $siswa->id, 'jenis' => 'kehadiran']) }}"
                                            data-values="{{ $valuesPayload }}">+ Kehadiran</button>
                                    @elseif($canCreateHistoryForSlot)
                                        <button type="button" class="btn o" data-academic-open data-history-required="true"
                                            data-type="kehadiran" data-title="Tambah kehadiran"
                                            data-store-url="{{ route('siswa.akademik.store', ['siswa' => $siswa->id, 'jenis' => 'kehadiran']) }}"
                                            data-values="{{ $valuesPayload }}">+ Kehadiran</button>
                                    @endif
                                </td>
                                <td>
                                    @forelse($termActivities as $activity)
                                        {{ $activity->nama_kegiatan }}: {{ $activity->predikat ?: '-' }}
                                        @if($canManageAcademicRecords || ($permission['ekskul'] ?? false))
                                            <div class="academic-record-actions">
                                                <button type="button" class="btn o" data-academic-open
                                                    data-type="ekskul"
                                                    data-title="Ubah ekstrakurikuler"
                                                    data-update-url="{{ route('siswa.akademik.update', ['siswa' => $siswa->id, 'jenis' => 'ekskul', 'record' => $activity->id]) }}"
                                                    data-values="{{ json_encode(['riwayat_kelas_id' => $history->id, 'semester' => $term, 'nama_kegiatan' => $activity->nama_kegiatan, 'predikat' => $activity->predikat], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}">Ubah</button>
                                                <form method="POST" action="{{ route('siswa.akademik.destroy', ['siswa' => $siswa->id, 'jenis' => 'ekskul', 'record' => $activity->id]) }}" data-confirm="Hapus baris ekstrakurikuler ini?" data-confirm-title="Hapus ekstrakurikuler?" data-confirm-ok="Ya, hapus" data-confirm-variant="danger">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn x">Hapus</button>
                                                </form>
                                            </div>
                                        @endif
                                        <br>
                                    @empty
                                        <p class="academic-record-empty">Belum ada data</p>
                                    @endforelse
                                    @if($history && ($canManageAcademicRecords || ($permission['ekskul'] ?? false)))
                                        <button type="button" class="btn o" data-academic-open
                                            data-type="ekskul"
                                            data-title="Tambah ekstrakurikuler"
                                            data-store-url="{{ route('siswa.akademik.store', ['siswa' => $siswa->id, 'jenis' => 'ekskul']) }}"
                                            data-values="{{ $valuesPayload }}">+ Ekskul</button>
                                    @elseif($canCreateHistoryForSlot)
                                        <button type="button" class="btn o" data-academic-open data-history-required="true"
                                            data-type="ekskul" data-title="Tambah ekstrakurikuler"
                                            data-store-url="{{ route('siswa.akademik.store', ['siswa' => $siswa->id, 'jenis' => 'ekskul']) }}"
                                            data-values="{{ $valuesPayload }}">+ Ekskul</button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @foreach($academicHistories as $history)
        @php
            $historyGrade = $history->kelas?->tingkat ?? \App\Support\Semester::tingkatDariNamaKelas($history->kelas?->nama ?? '');
            $currentYearElectives = $siswa->mapelDiikuti
                ->where('tahun_ajaran_id', $history->tahun_ajaran_id)
                ->filter(fn ($assignment) => $assignment->diampu_ganjil || $assignment->diampu_genap)
                ->filter(fn ($assignment) => $assignment->mapel?->fase
                    ->contains(fn ($phaseSubject) => $phaseSubject->fase === 'F' && $phaseSubject->kategori === 'pilihan'));
            $selectedElectiveIds = $currentYearElectives->pluck('mapel_id')->map(fn ($id) => (int) $id)->all();
            $raporHistory = $academicRaporByHistory->get($history->id);
        @endphp

        @if($canManageAcademicRecords && in_array($historyGrade, ['XI', 'XII'], true))
            <section class="academic-record-section">
                <h4>Mapel Pilihan Fase F Kelas {{ $historyGrade }} · {{ $history->tahunAjaran?->nama ?? 'Tahun ajaran tidak tersedia' }}</h4>
                <form method="POST" action="{{ route('siswa.akademik.pilihan', $siswa->id) }}" class="academic-elective-form">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="tahun_ajaran_id" value="{{ $history->tahun_ajaran_id }}">
                    <input type="hidden" name="tingkat" value="{{ $historyGrade }}">
                    <div class="academic-elective-options">
                        @foreach($academicElectiveOptions as $elective)
                            <label>
                                <input type="checkbox" name="mapel_pilihan[]" value="{{ $elective->mapel_id }}"
                                    @checked(in_array((int) $elective->mapel_id, $selectedElectiveIds, true))>
                                <span>{{ $elective->mapel?->nama }}</span>
                            </label>
                        @endforeach
                    </div>
                    <p class="academic-record-empty">Mapel yang sudah memiliki nilai tidak dapat dihapus. Pilihan XI disalin otomatis ke XII, lalu admin dapat menyesuaikannya.</p>
                    <div><button type="submit" class="btn a">Simpan Mapel Pilihan</button></div>
                </form>
            </section>
        @endif

        @if($raporHistory)
            <section class="academic-record-section">
                <h4>Preview Rapor · {{ $history->tahunAjaran?->nama ?? 'Tahun ajaran tidak tersedia' }} · {{ $history->kelas?->nama ?? 'Kelas tidak tersedia' }}</h4>
                @include('rapor._laporan', [
                    'siswa' => $siswa,
                    'sekolah' => (object) [],
                    'riwayatKelas' => $history,
                    'taNama' => $history->tahunAjaran?->nama ?? 'Tahun ajaran tidak tersedia',
                    'filterSem' => 'Semua',
                    'rapor' => $raporHistory,
                    'slotSemesters' => ['Ganjil', 'Genap'],
                    'emptySemesters' => [],
                    'optNilai' => true,
                    'optHadir' => false,
                    'optEkskul' => false,
                    'optNaik' => false,
                    'adminPreview' => true,
                ])
            </section>
        @endif
    @endforeach

    <dialog class="academic-record-dialog">
        <form method="POST" data-academic-form>
            @csrf
            <input type="hidden" name="_method" value="PUT" data-academic-method disabled>
            <h4 data-academic-title>Data akademik</h4>
            <input type="hidden" name="riwayat_kelas_id">
            <div data-academic-history-fields hidden>
                <p class="academic-record-empty">Riwayat untuk tingkat ini belum ada. Pilih tahun ajaran dan kelas untuk membuatnya.</p>
                <input type="hidden" name="tingkat" disabled>
                <label>Tahun ajaran
                    <select name="tahun_ajaran_id" disabled>
                        <option value="">Pilih tahun ajaran</option>
                        @foreach($academicYearOptions as $yearOption)
                            <option value="{{ $yearOption->id }}">{{ $yearOption->nama }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Kelas
                    <select name="kelas_id" disabled>
                        <option value="">Pilih kelas</option>
                        @foreach($academicClassOptions as $classOption)
                            <option value="{{ $classOption->id }}" data-grade="{{ $classOption->tingkat ?? \App\Support\Semester::tingkatDariNamaKelas($classOption->nama) }}">{{ $classOption->nama }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <label>Semester
                <select name="semester" required>
                    <option value="Ganjil">Ganjil</option>
                    <option value="Genap">Genap</option>
                </select>
            </label>
            <div data-academic-fields="nilai" hidden>
                <label>Mata pelajaran
                    <select name="mapel_id" required></select>
                </label>
                <label>Nilai (0–100)
                    <input type="number" name="nilai_angka" min="0" max="100" step="0.01" required>
                </label>
            </div>
            <div data-academic-fields="kehadiran" hidden>
                <label>Sakit (hari)<input type="number" name="sakit" min="0" max="65535" step="1" required></label>
                <label>Izin (hari)<input type="number" name="izin" min="0" max="65535" step="1" required></label>
                <label>Alpa (hari)<input type="number" name="alpa" min="0" max="65535" step="1" required></label>
                <label>Catatan kokurikuler<textarea name="kokurikuler"></textarea></label>
            </div>
            <div data-academic-fields="ekskul" hidden>
                <label>Nama kegiatan<input type="text" name="nama_kegiatan" maxlength="100" required></label>
                <label>Predikat<input type="text" name="predikat" maxlength="30"></label>
            </div>
            <div class="academic-record-dialog-actions">
                <button type="button" class="btn o" data-academic-close>Batal</button>
                <button type="submit" class="btn">Simpan</button>
            </div>
        </form>
    </dialog>
</div>

@pushOnce('scripts')
<script>
document.addEventListener('click', event => {
    const trigger = event.target.closest('[data-academic-open]');
    if (trigger) {
        const wrapper = trigger.closest('.academic-records');
        const dialog = wrapper.querySelector('dialog');
        const form = dialog.querySelector('[data-academic-form]');
        const values = JSON.parse(trigger.dataset.values || '{}');
        const method = form.querySelector('[data-academic-method]');
        const type = trigger.dataset.type;
        const historyFields = dialog.querySelector('[data-academic-history-fields]');
        const requiresHistory = trigger.dataset.historyRequired === 'true';

        form.reset();
        form.action = trigger.dataset.updateUrl || trigger.dataset.storeUrl;
        method.disabled = !trigger.dataset.updateUrl;
        dialog.querySelector('[data-academic-title]').textContent = trigger.dataset.title;
        historyFields.hidden = !requiresHistory;
        historyFields.querySelectorAll('input,select').forEach(field => {
            field.disabled = !requiresHistory;
            field.required = requiresHistory && field.name !== 'tingkat';
        });
        dialog.querySelectorAll('[data-academic-fields]').forEach(fields => {
            fields.hidden = fields.dataset.academicFields !== type;
            fields.querySelectorAll('input,select,textarea').forEach(field => {
                field.disabled = fields.hidden;
            });
        });
        const selectedGrade = values.tingkat || '';
        const classSelect = historyFields.querySelector('[name="kelas_id"]');
        classSelect.querySelectorAll('option').forEach(option => {
            const matchesGrade = !option.value || option.dataset.grade === selectedGrade;
            option.hidden = !matchesGrade;
            option.disabled = !matchesGrade;
        });
        classSelect.value = '';

        const mapelSelect = form.elements.namedItem('mapel_id');
        if (type === 'nilai') {
            const options = JSON.parse(trigger.dataset.mapelOptions || '[]');
            mapelSelect.replaceChildren(new Option('Pilih mata pelajaran', ''));
            options.forEach(option => mapelSelect.add(new Option(option.label, option.id)));
        }

        Object.entries(values).forEach(([name, value]) => {
            const field = form.elements.namedItem(name);
            if (field) {
                field.value = value ?? '';
            }
        });
        dialog.showModal();
        return;
    }

    const close = event.target.closest('[data-academic-close]');
    if (close) {
        close.closest('dialog').close();
    }
});
</script>
@endPushOnce
