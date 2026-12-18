<?php

namespace App\Http\Controllers\Admin;

use App\Exports\FormattedTableExport;
use App\Http\Controllers\Controller;
use App\Models\Admin\CatatanAktivitas;
use App\Models\SekolahKelas;
use App\Models\SekolahMapel;
use App\Models\SekolahTahunAjaran;
use App\Models\SiswaBiodata;
use App\Models\SiswaRiwayatKelas;
use App\Services\AksesGuru;
use App\Services\RaporService;
use App\Services\SiswaMapelService;
use App\Support\FotoSiswa;
use App\Support\Semester;
use App\Support\StudentSearch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DataSiswaController extends Controller
{
    public function index(Request $request): View
    {
        $tahunAjaranList = SekolahTahunAjaran::orderBy('nama')->get(['id', 'nama']);
        $taAktifObj = SekolahTahunAjaran::where('sedang_berjalan', 1)->first();
        $taAktifDefaultId = $taAktifObj?->id ?? $tahunAjaranList->first()?->id;

        $selectedYearInput = $request->input('tahun_ajaran');
        if ($request->hasSession()) {
            if ($request->has('tahun_ajaran')) {
                $isValidYearSelection = $selectedYearInput === '*'
                    || (is_numeric($selectedYearInput)
                        && $tahunAjaranList->contains('id', (int) $selectedYearInput));
                if ($isValidYearSelection) {
                    $request->session()->put('data_siswa_tahun_ajaran_id', $selectedYearInput);
                } else {
                    $request->session()->forget('data_siswa_tahun_ajaran_id');
                }
            } else {
                $selectedYearInput = $request->session()->get('data_siswa_tahun_ajaran_id');
            }
        }

        $allYearsSelected = $selectedYearInput === '*';
        $tahunAjaranTerpilih = filled($selectedYearInput) && ! $allYearsSelected
            ? $tahunAjaranList->firstWhere('id', (int) $selectedYearInput)
            : null;
        $taAktifObj = $tahunAjaranTerpilih
            ?? $taAktifObj
            ?? $tahunAjaranList->first();
        $taAktifId = $allYearsSelected ? null : ($taAktifObj?->id ?? 0);
        $tahunAjaranTerpilihId = $allYearsSelected ? '*' : $taAktifObj?->id;
        $taAktif = $allYearsSelected ? 'Semua Tahun Ajaran' : ($taAktifObj?->nama ?? '2024/2025');

        $kelasSelected = (string) $request->input('kelas', '');
        $search = trim($request->input('q', ''));
        $statusFilter = trim($request->input('st', 'Aktif'));
        if ($statusFilter === '') {
            $statusFilter = 'Aktif';
        }

        $kelasList = SekolahKelas::orderBy('nama')->pluck('nama')->toArray();
        sort($kelasList, SORT_NATURAL);

        $query = $this->studentScopeQuery($taAktifId, $kelasSelected, $statusFilter, $search, true);
        $siswaList = $query->with(['riwayatKelas' => function (Relation $historyQuery) use ($taAktifId, $kelasSelected, $statusFilter): void {
            $this->applyHistoryFilters($historyQuery, $taAktifId, $kelasSelected, $statusFilter, true);
            $historyQuery->with('kelas')->orderByDesc('tahun_ajaran_id');
        }])
            ->with(['riwayatKelasAkademik' => function (Relation $historyQuery): void {
                $historyQuery->whereNull('deleted_at')
                    ->with(['kelas', 'tahunAjaran', 'nilai.mapel', 'kehadiran', 'ekskul'])
                    ->orderBy('tahun_ajaran_id');
            }])
            ->with('berkas')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();
        $academicMapelOptions = SekolahMapel::query()->orderBy('nama')->get(['id', 'nama', 'kode']);
        $academicElectiveOptions = app(SiswaMapelService::class)->pilihan();
        $siswaList->getCollection()->load(['mapelDiikuti.mapel.fase']);
        $academicYearOptions = $tahunAjaranList;
        $academicClassOptions = SekolahKelas::query()->orderBy('nama')->get(['id', 'nama', 'tingkat']);
        $oldInput = $request->hasSession()
            ? $request->session()->get('_old_input', [])
            : [];
        $formOpen = $request->query('panel') === 'form'
            || ($oldInput['_form_panel'] ?? null) === '1';
        $formMode = $request->query('mode', $oldInput['_form_mode'] ?? 'create');
        $formMode = is_string($formMode) && in_array($formMode, ['create', 'edit'], true)
            ? $formMode
            : 'create';
        $formStudent = null;
        if ($formOpen && $formMode === 'edit') {
            $formStudentId = $request->query('siswa', $oldInput['_form_siswa'] ?? null);
            abort_unless(is_numeric($formStudentId) && (int) $formStudentId > 0, 404);
            $formStudent = $this->studentScopeQuery($taAktifId, $kelasSelected, $statusFilter, $search, true)
                ->with([
                    'berkas',
                    'riwayatKelas' => static function ($query): void {
                        $query->with(['kelas', 'tahunAjaran'])->orderByDesc('tahun_ajaran_id');
                    },
                ])
                ->findOrFail((int) $formStudentId);
        }

        $formData = app(FormPendataanController::class)->formOptions($formStudent, $taAktifId);
        $formCloseQuery = $request->query();
        unset($formCloseQuery['panel'], $formCloseQuery['mode'], $formCloseQuery['siswa']);
        $formCloseUrl = route('admin.data-siswa', $formCloseQuery);

        if ($request->hasSession()) {
            $sessionErrors = $request->session()->get('errors');
            $hasValidationErrors = $sessionErrors instanceof ViewErrorBag && $sessionErrors->any();
            $hasFlashNotification = $request->session()->has('success')
                || $request->session()->has('error')
                || $request->session()->has('info');

            if (! $hasValidationErrors && ! $hasFlashNotification) {
                $request->session()->now('info', 'Data siswa berhasil ditampilkan.');
            }
        }

        return view('admin.data-siswa', compact(
            'taAktif',
            'tahunAjaranList',
            'tahunAjaranTerpilihId',
            'kelasList',
            'kelasSelected',
            'search',
            'statusFilter',
            'siswaList',
            'taAktifDefaultId',
            'academicMapelOptions',
            'academicElectiveOptions',
            'academicYearOptions',
            'academicClassOptions',
            'formOpen',
            'formData',
            'formCloseUrl'
        ));
    }

    public function importView(): RedirectResponse
    {
        return redirect()->route('admin.import', ['tab' => 'siswa']);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $taAktifId = $this->selectedAcademicYearId($request);
        $kelasSelected = (string) $request->input('kelas', '');
        $statusFilter = trim((string) $request->input('st', ''));
        $search = trim((string) $request->input('q', ''));
        $siswaList = $this->studentScopeQuery($taAktifId, $kelasSelected, $statusFilter, $search, true)
            ->with(['riwayatKelas' => function (Relation $query) use ($taAktifId, $kelasSelected, $statusFilter): void {
                $this->applyHistoryFilters($query, $taAktifId, $kelasSelected, $statusFilter, true);
                $query->with('kelas')->orderByDesc('tahun_ajaran_id');
            }])
            ->orderBy('nama_lengkap')
            ->get();

        $rows = $siswaList->map(function (SiswaBiodata $siswa): array {
            $riwayat = $siswa->riwayatKelas->first();

            return [
                $siswa->nisn,
                $siswa->nomor_induk,
                $siswa->nama_lengkap,
                $riwayat?->kelas?->nama ?? '-',
                $siswa->jenis_kelamin,
                $siswa->tempat_lahir,
                $siswa->tanggal_lahir,
                $siswa->agama,
                $riwayat?->status ?? '-',
            ];
        })->all();

        return Excel::download(
            new FormattedTableExport(
                'Data Siswa',
                ['NISN', 'NIS', 'Nama', 'Kelas', 'Jenis Kelamin', 'Tempat Lahir', 'Tanggal Lahir', 'Agama', 'Status'],
                $rows,
                ['A' => 16, 'B' => 16, 'C' => 32, 'D' => 18, 'E' => 18, 'F' => 22, 'G' => 18, 'H' => 18, 'I' => 20]
            ),
            'data-siswa-'.now()->format('Ymd-His').'.xlsx',
            ExcelWriter::XLSX
        );
    }

    public function pdf(Request $request, int $id): Response
    {
        $taAktifId = $this->selectedAcademicYearId($request);
        $siswa = SiswaBiodata::with(['riwayatKelas' => function ($query) use ($taAktifId) {
            if ($taAktifId !== null) {
                $query->where('tahun_ajaran_id', $taAktifId);
            }
            $query->with(['kelas', 'tahunAjaran'])->orderByDesc('tahun_ajaran_id');
        }])->findOrFail($id);

        return Pdf::loadView('admin.siswa-pdf', compact('siswa'))
            ->setPaper('a4')
            ->stream('biodata-siswa-'.$siswa->nisn.'.pdf');
    }

    public function pdfAll(Request $request): Response
    {
        $taId = $this->selectedAcademicYearId($request);
        $kelasSelected = (string) $request->input('kelas', '');
        $statusFilter = (string) $request->input('st', '');
        $search = trim((string) $request->input('q', ''));

        $siswaList = $this->studentScopeQuery($taId, $kelasSelected, $statusFilter, $search, true)
            ->with(['riwayatKelas' => function (Relation $historyQuery) use ($taId, $kelasSelected, $statusFilter): void {
                $this->applyHistoryFilters($historyQuery, $taId, $kelasSelected, $statusFilter, true);
                $historyQuery->with(['kelas', 'tahunAjaran'])->orderByDesc('tahun_ajaran_id');
            }])
            ->orderBy('nama_lengkap')
            ->get();

        $tahunAjaranLabel = $taId === null
            ? 'Semua Tahun Ajaran'
            : (SekolahTahunAjaran::find($taId)?->nama ?? '-');
        $kelasLabel = $kelasSelected !== '' && $kelasSelected !== '*'
            ? $kelasSelected
            : 'Semua Kelas';

        return Pdf::loadView('admin.siswa-daftar-pdf', compact('siswaList', 'tahunAjaranLabel', 'kelasLabel'))
            ->setPaper('a4', 'landscape')
            ->stream('daftar-siswa-'.now()->format('Ymd-His').'.pdf');
    }

    public function foto(Request $request, int $id, AksesGuru $aksesGuru): BinaryFileResponse
    {
        $this->authorizeGuruStudent($request, $aksesGuru, $id);
        $siswa = SiswaBiodata::findOrFail($id);
        $slot = $request->query('slot');
        if ($slot === null) {
            $path = $siswa->foto;
        } elseif (is_string($slot) && array_key_exists($slot, FotoSiswa::SLOTS)) {
            $path = $siswa->{$slot};
        } else {
            abort(404);
        }
        abort_if(! $path, 404);

        $headers = [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if (str_starts_with($path, 'siswa/foto/')) {
            $filename = substr($path, strlen('siswa/foto/'));
            abort_if(
                $filename === ''
                    || basename($filename) !== $filename
                    || ! in_array(strtolower(pathinfo($filename, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true),
                404
            );

            $disk = Storage::disk('local');
            abort_unless($disk->exists($path), 404);

            return response()->file($disk->path($path), $headers);
        }

        if (str_starts_with($path, 'uploads/foto/')) {
            $filename = substr($path, strlen('uploads/foto/'));
            abort_if(
                $filename === ''
                    || basename($filename) !== $filename
                    || ! in_array(strtolower(pathinfo($filename, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true),
                404
            );

            $legacyPath = public_path('uploads/foto/'.$filename);
            abort_unless(is_file($legacyPath), 404);

            return response()->file($legacyPath, $headers);
        }

        abort(404);
    }

    public function berkas(Request $request, int $id, string $jenis, AksesGuru $aksesGuru): StreamedResponse
    {
        $this->authorizeGuruStudent($request, $aksesGuru, $id);
        abort_unless(in_array($jenis, ['kk', 'akta', 'ijazah_smp', 'surat_pindah'], true), 404);

        $berkas = SiswaBiodata::findOrFail($id)
            ->berkas()
            ->where('jenis', $jenis)
            ->firstOrFail();
        $disk = Storage::disk('local');
        abort_unless($disk->exists($berkas->lokasi), 404);

        return $disk->download($berkas->lokasi, $berkas->nama_file, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function show(int $id, RaporService $raporService, SiswaMapelService $siswaMapelService): View
    {
        $siswa = $this->studentWithDetails($id);
        $academicMapelOptions = SekolahMapel::query()->orderBy('nama')->get(['id', 'nama', 'kode']);
        $academicElectiveOptions = $siswaMapelService->pilihan();
        $academicYearOptions = SekolahTahunAjaran::query()->orderBy('nama')->get(['id', 'nama']);
        $academicClassOptions = SekolahKelas::query()->orderBy('nama')->get(['id', 'nama', 'tingkat']);
        $academicRaporByHistory = $siswa->riwayatKelas
            ->mapWithKeys(fn (SiswaRiwayatKelas $history): array => [
                $history->id => $raporService->susun($siswa, $history),
            ]);

        return view('admin.siswa-detail', compact(
            'siswa',
            'academicMapelOptions',
            'academicElectiveOptions',
            'academicYearOptions',
            'academicClassOptions',
            'academicRaporByHistory'
        ));
    }

    private function studentWithDetails(int $id): SiswaBiodata
    {
        return SiswaBiodata::aktif()->with([
            'riwayatKelas' => function ($query): void {
                $query->with(['kelas', 'tahunAjaran', 'nilai.mapel', 'kehadiran', 'ekskul'])->orderBy('tahun_ajaran_id');
            },
            'mapelDiikuti.mapel.fase',
            'berkas',
        ])->findOrFail($id);
    }

    private function studentScopeQuery(
        ?int $tahunAjaranId,
        string $kelas,
        string $status,
        string $search,
        bool $showTerminalStatusesAcrossYears = false
    ): Builder {
        $query = match ($status) {
            'Aktif' => SiswaBiodata::aktif($tahunAjaranId),
            'Lulus' => SiswaBiodata::graduated(),
            'Pindah keluar' => SiswaBiodata::alumni()
                ->whereNotIn('siswa_biodata.id', SiswaBiodata::graduated()->select('id')),
            '*' => SiswaBiodata::query(),
            default => SiswaBiodata::aktif($tahunAjaranId),
        };
        $ignoreYear = $showTerminalStatusesAcrossYears && in_array($status, ['Lulus', 'Pindah keluar'], true);
        $filterYearId = $ignoreYear ? null : $tahunAjaranId;
        if ($filterYearId !== null || ($kelas !== '' && $kelas !== '*')) {
            $query->whereHas('riwayatKelas', function (Builder $historyQuery) use ($filterYearId, $kelas, $status, $showTerminalStatusesAcrossYears): void {
                $this->applyHistoryFilters($historyQuery, $filterYearId, $kelas, $status, $showTerminalStatusesAcrossYears);
            });
        }

        if ($search !== '') {
            StudentSearch::apply($query, $search);
        }

        return $query;
    }

    private function authorizeGuruStudent(Request $request, AksesGuru $aksesGuru, int $siswaId): void
    {
        if ($request->routeIs('guru.*')) {
            $lingkup = $request->input('tab', 'mapel');
            abort_unless($aksesGuru->bolehMelihatSiswa($request->user(), $siswaId, $lingkup), 403);
        }
    }

    private function applyHistoryFilters(
        Builder|Relation $query,
        ?int $tahunAjaranId,
        string $kelas,
        string $status,
        bool $showTerminalStatusesAcrossYears = false
    ): void {
        $isTerminalStatus = in_array($status, ['Lulus', 'Pindah keluar'], true);
        if ($tahunAjaranId !== null && ! ($showTerminalStatusesAcrossYears && $isTerminalStatus)) {
            $query->where('tahun_ajaran_id', $tahunAjaranId);
        }

        if ($kelas !== '' && $kelas !== '*') {
            $query->whereHas('kelas', fn (Builder $kelasQuery) => $kelasQuery->where('nama', $kelas));
        }

        if ($status !== '' && $status !== '*' && ! $isTerminalStatus) {
            $query->where('status', $status);
        }
    }

    public function bulkUpdate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun_ajaran' => ['required', 'integer', 'exists:sekolah_tahun_ajaran,id'],
            'kelas' => ['nullable', 'string', 'max:64'],
            'st' => ['nullable', 'in:*,Aktif,Lulus,Pindah keluar'],
            'q' => ['nullable', 'string', 'max:150'],
            'siswa_ids' => ['sometimes', 'array', 'min:1'],
            'siswa_ids.*' => ['required', 'integer', 'distinct', 'exists:siswa_biodata,id'],
            'target_kelas' => ['required', 'string', 'exists:sekolah_kelas,nama'],
            'target_status' => ['nullable', 'in:Aktif'],
        ]);

        $sourceYearId = (int) $validated['tahun_ajaran'];
        $sourceClass = $validated['kelas'] ?? '';
        if ($sourceClass !== '' && $sourceClass !== '*' && ! SekolahKelas::where('nama', $sourceClass)->exists()) {
            return back()->with('error', 'Filter kelas tidak valid.');
        }
        $sourceStatus = $validated['st'] ?? '';
        $search = trim($validated['q'] ?? '');
        $targetClass = SekolahKelas::where('nama', $validated['target_kelas'])->firstOrFail();
        $targetStatus = $validated['target_status'] ?? null;

        $studentsQuery = $this->studentScopeQuery($sourceYearId, $sourceClass, $sourceStatus, $search);
        if (isset($validated['siswa_ids'])) {
            $studentsQuery->whereIn('id', $validated['siswa_ids']);
        }

        $students = $studentsQuery
            ->with(['riwayatKelas' => function (Relation $historyQuery) use ($sourceYearId, $sourceClass, $sourceStatus): void {
                $this->applyHistoryFilters($historyQuery, $sourceYearId, $sourceClass, $sourceStatus);
            }])
            ->get()
            ->keyBy('id');
        $studentIds = isset($validated['siswa_ids'])
            ? $validated['siswa_ids']
            : $students->keys()->all();

        if ($studentIds === []) {
            return back()->with('error', 'Tidak ada siswa yang cocok dengan filter untuk diedit.');
        }

        $studentNames = SiswaBiodata::whereIn('id', $studentIds)
            ->pluck('nama_lengkap', 'id');
        $results = [];
        $year = SekolahTahunAjaran::findOrFail($sourceYearId);

        DB::transaction(function () use ($studentIds, $students, $studentNames, $sourceYearId, $targetClass, $targetStatus, $year, $request, &$results): void {
            foreach ($studentIds as $studentId) {
                $student = $students->get($studentId);
                $studentName = $studentNames->get($studentId, "Siswa #{$studentId}");

                if (! $student) {
                    $results[] = [
                        'nama' => $studentName,
                        'berhasil' => false,
                        'pesan' => 'Tidak sesuai dengan filter tahun ajaran, kelas, status, atau pencarian.',
                    ];

                    continue;
                }

                $histories = SiswaRiwayatKelas::query()
                    ->where('siswa_id', $studentId)
                    ->where('tahun_ajaran_id', $sourceYearId)
                    ->lockForUpdate()
                    ->get();

                if ($histories->count() !== 1) {
                    $results[] = [
                        'nama' => $studentName,
                        'berhasil' => false,
                        'pesan' => $histories->isEmpty()
                            ? 'Riwayat kelas aktif pada tahun ajaran terpilih tidak ditemukan.'
                            : 'Riwayat kelas aktif ganda pada tahun ajaran terpilih; kelas tidak diubah.',
                    ];

                    continue;
                }

                $history = $histories->first();
                $sourceKelas = SekolahKelas::find($history->kelas_id);
                if (! $sourceKelas) {
                    $results[] = [
                        'nama' => $studentName,
                        'berhasil' => false,
                        'pesan' => 'Kelas asal pada riwayat siswa tidak ditemukan.',
                    ];

                    continue;
                }

                $gradeSemesters = DB::table('siswa_nilai')
                    ->where('riwayat_kelas_id', $history->id)
                    ->distinct()
                    ->pluck('semester');
                $incompatibleSemester = $gradeSemesters->first(function (string $semester) use ($sourceKelas, $targetClass): bool {
                    if (! in_array($semester, ['Ganjil', 'Genap'], true)) {
                        return true;
                    }

                    $gradeLevel = Semester::tingkatDariNomor(Semester::nomor($sourceKelas->tingkat, $semester));

                    return $gradeLevel !== $targetClass->tingkat;
                });

                if ($incompatibleSemester !== null) {
                    $results[] = [
                        'nama' => $studentName,
                        'berhasil' => false,
                        'pesan' => "Kelas tujuan tingkat {$targetClass->tingkat} tidak sesuai dengan tingkat nilai semester {$incompatibleSemester}.",
                    ];

                    continue;
                }

                $previousClassName = $sourceKelas->nama;
                $wasChanged = $history->kelas_id !== $targetClass->id
                    || ($targetStatus !== null && $history->status !== $targetStatus);

                if ($wasChanged) {
                    $history->kelas_id = $targetClass->id;
                    if ($targetStatus !== null) {
                        $history->status = $targetStatus;
                    }
                    $history->save();

                    CatatanAktivitas::create([
                        'pengguna_id' => auth()->id(),
                        'peran' => auth()->user()->peran,
                        'aksi' => 'pindah_kelas_massal',
                        'keterangan' => "Memindahkan {$studentName} dari kelas {$previousClassName} ke {$targetClass->nama} tahun ajaran {$year->nama}.",
                        'objek_tipe' => 'siswa',
                        'objek_id' => $studentId,
                        'alamat_ip' => $request->ip(),
                    ]);
                }

                $results[] = [
                    'nama' => $studentName,
                    'berhasil' => true,
                    'pesan' => $wasChanged
                        ? "Berhasil dipindahkan dari {$previousClassName} ke {$targetClass->nama}."
                        : "Sudah berada di kelas {$targetClass->nama}; tidak ada perubahan.",
                ];
            }
        });

        $successCount = collect($results)->where('berhasil', true)->count();
        $failedCount = count($results) - $successCount;
        $response = back()->with('bulk_move_results', $results);

        if ($failedCount > 0 && $successCount === 0) {
            return $response->with('error', "Tidak ada siswa yang dipindahkan; {$failedCount} siswa ditolak.");
        }

        return $response->with('success', "{$successCount} siswa berhasil diproses; {$failedCount} siswa ditolak. Tahun ajaran {$year->nama}.");
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun_ajaran' => ['required', 'string'],
            'kelas' => ['nullable', 'string', 'max:64'],
            'st' => ['nullable', 'in:*,Aktif,Lulus,Pindah keluar'],
            'q' => ['nullable', 'string', 'max:150'],
            'konfirmasi' => ['required', 'in:hapus'],
            'siswa_ids' => ['sometimes', 'array', 'min:1'],
            'siswa_ids.*' => ['required', 'integer', 'distinct', 'exists:siswa_biodata,id'],
        ]);

        $selectedYear = $validated['tahun_ajaran'];
        $yearId = null;
        if ($selectedYear !== '*') {
            if (! ctype_digit($selectedYear) || ! SekolahTahunAjaran::whereKey((int) $selectedYear)->exists()) {
                return back()->with('error', 'Filter tahun ajaran tidak valid.');
            }
            $yearId = (int) $selectedYear;
        }

        $selectedClass = $validated['kelas'] ?? '';
        if ($selectedClass !== '' && $selectedClass !== '*' && ! SekolahKelas::where('nama', $selectedClass)->exists()) {
            return back()->with('error', 'Filter kelas tidak valid.');
        }
        if ($yearId === null && ($selectedClass === '' || $selectedClass === '*') && ! isset($validated['siswa_ids'])) {
            return back()->with('error', 'Pilih tahun ajaran tertentu atau kelas tertentu agar penghapusan massal memiliki batas yang jelas.');
        }

        $query = $this->studentScopeQuery(
            $yearId,
            $selectedClass,
            $validated['st'] ?? '',
            trim($validated['q'] ?? '')
        );
        if (isset($validated['siswa_ids'])) {
            $query->whereIn('id', $validated['siswa_ids']);
        }
        $deletedCount = 0;
        DB::transaction(function () use ($query, &$deletedCount, $request): void {
            $query->orderBy('id')->chunkById(200, function ($students) use (&$deletedCount): void {
                foreach ($students as $student) {
                    $student->delete();
                    $deletedCount++;
                }
            });

            if ($deletedCount > 0) {
                CatatanAktivitas::create([
                    'pengguna_id' => auth()->id(),
                    'peran' => auth()->user()->peran,
                    'aksi' => 'hapus_siswa_massal',
                    'keterangan' => "Memindahkan {$deletedCount} data siswa ke Tempat Sampah melalui aksi massal.",
                    'objek_tipe' => 'siswa',
                    'alamat_ip' => $request->ip(),
                ]);
            }
        });

        if ($deletedCount === 0) {
            return back()->with('error', 'Tidak ada siswa yang cocok dengan filter untuk dihapus.');
        }

        return back()->with('success', "{$deletedCount} data siswa berhasil dipindahkan ke Tempat Sampah.");
    }

    private function selectedAcademicYearId(Request $request): ?int
    {
        $selectedId = $request->input('tahun_ajaran');
        if ($selectedId === '*') {
            return null;
        }

        if (is_numeric($selectedId) && SekolahTahunAjaran::whereKey($selectedId)->exists()) {
            return (int) $selectedId;
        }

        return (int) (
            SekolahTahunAjaran::where('sedang_berjalan', 1)->value('id')
            ?? SekolahTahunAjaran::orderBy('nama')->value('id')
            ?? 0
        );
    }

    public function destroy(int $id)
    {
        $siswa = SiswaBiodata::findOrFail($id);
        $nama = $siswa->nama_lengkap ?? 'Siswa';
        $siswa->delete(); // Soft delete ke tempat sampah

        return back()->with('success', "Data {$nama} berhasil dipindahkan ke Tempat Sampah.");
    }
}
