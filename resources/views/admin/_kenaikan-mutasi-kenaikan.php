@if($isAdmin && $kelasAsal === '*')
    @forelse($kelasKenaikanData as $kelasData)
        @include('admin._kenaikan-mutasi-kenaikan-form', [
            'kelasAsal' => $kelasData['kelasAsal'],
            'siswaList' => $kelasData['siswaList'],
            'isKelas12' => $kelasData['isKelas12'],
            'kelasNaikList' => $kelasData['kelasNaikList'],
            'nextKelasMap' => $nextKelasMap,
            'judulTingkat' => $kelasData['judulTingkat'],
            'tampilkanBadgeRombel' => true,
        ])
    @empty
        <div class="note" style="margin-bottom:14px">
            ℹ Tidak ada siswa aktif yang belum diproses pada tahun ajaran {{ $taAktif }}.
        </div>
    @endforelse
@else
    @include('admin._kenaikan-mutasi-kenaikan-form', [
        'kelasAsal' => $kelasAsal,
        'siswaList' => $siswaList,
        'isKelas12' => $isKelas12,
        'kelasNaikList' => $kelasNaikList,
        'nextKelasMap' => $nextKelasMap,
        'judulTingkat' => null,
        'tampilkanBadgeRombel' => false,
    ])
@endif

<div class="note" role="note" style="margin-top:14px;align-items:flex-start">
    <span aria-hidden="true">ℹ️</span>
    <div>
        <b>Catatan Sistem</b>
        <ul style="margin:6px 0 0;padding-left:18px;line-height:1.6">
            <li>Wali kelas hanya dapat memproses kenaikan kelas untuk kelas yang diampunya.</li>
            <li>Siswa kelas XII dengan keputusan Lulus otomatis berstatus <b>Lulus</b> dan masuk ke Data Alumni.</li>
            <li>Untuk memindahkan siswa antar kelas pada tahun ajaran berjalan, gunakan tombol perpindahan kelas (⇄) di Data Siswa.</li>
        </ul>
    </div>
</div>

@push('scripts')
<script>
function setSemuaHasil(button, aksi) {
    var form = button.closest('form');
    if (!form) return;

    form.querySelectorAll('.sel-keputusan').forEach(function(sel) {
        var id = sel.getAttribute('data-id');
        for (var i = 0; i < sel.options.length; i++) {
            if (sel.options[i].value === aksi) {
                sel.selectedIndex = i;
                updateTargetKelas(sel, id);
                break;
            }
        }
    });
}

function updateTargetKelas(sel, id) {
    var form = sel.closest('form');
    var wrap = form ? form.querySelector('#target-wrap-' + id) : null;
    if (!wrap) return;

    var val = sel.value;
    var targetSelect = wrap.querySelector('.sel-tujuan');
    if (targetSelect) {
        var isNaik = val === 'Naik';
        targetSelect.style.display = isNaik ? '' : 'none';
        targetSelect.disabled = !isNaik;
    }

    var statusClass = 'target-status-' + val.toLowerCase();
    wrap.querySelectorAll('.target-status').forEach(function(status) {
        status.classList.toggle('target-status-hidden', !status.classList.contains(statusClass));
    });
}
</script>
@endpush
