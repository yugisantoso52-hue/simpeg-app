@php
    $oldJabatans = old('riwayat_jabatan', (isset($pegawai) && $pegawai->riwayatJabatan instanceof \Illuminate\Support\Collection) ? $pegawai->riwayatJabatan->all() : []);
    $jabatanList = is_array($oldJabatans) && count($oldJabatans) > 0 ? array_values($oldJabatans) : [null];
    $jabatanOptionsData = $jabatan->map(fn ($j) => [
        'id' => $j->id,
        'label' => $j->nama_jabatan . ($j->kelas_jabatan ? " (Grade {$j->kelas_jabatan})" : ''),
    ])->values()->all();
    $unitOptionsData = $unitKerja->map(fn ($u) => [
        'id' => $u->id,
        'label' => $u->nama_unit,
    ])->values()->all();
@endphp
<div id="section-jabatan" class="mt-6 border-t pt-6 space-y-4">
    <input type="hidden" name="riwayat_jabatan_submitted" value="1">
    <div class="flex justify-between items-center">
        <h3 class="text-lg font-semibold text-gray-800">Riwayat Jabatan</h3>
        <button type="button" id="add-jabatan-btn" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-3 py-1.5 rounded-lg shadow-sm transition">
            + Tambah Riwayat Jabatan
        </button>
    </div>

    <div class="overflow-x-auto rounded-lg border border-gray-200">
        <table class="min-w-full divide-y divide-gray-200 text-sm" id="jabatan-table">
            <thead class="bg-gray-50 text-gray-700 font-medium">
                <tr>
                    <th class="px-3 py-2 text-left w-1/4">Jabatan</th>
                    <th class="px-3 py-2 text-left w-1/4">Unit Kerja</th>
                    <th class="px-3 py-2 text-center w-36">TMT Jabatan</th>
                    <th class="px-3 py-2 text-left">Nomor SK</th>
                    <th class="px-3 py-2 text-center w-36">Tanggal SK</th>
                    <th class="px-3 py-2 text-center w-28">Status</th>
                    <th class="px-3 py-2 text-left">File SK</th>
                    <th class="px-3 py-2 text-center w-20">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white" id="jabatan-tbody">
                @foreach($jabatanList as $index => $rj)
                    @php
                        $idVal = is_array($rj) ? ($rj['id'] ?? '') : ($rj->id ?? '');
                        $jabIdVal = is_array($rj) ? ($rj['jabatan_id'] ?? '') : ($rj->jabatan_id ?? '');
                        $unitIdVal = is_array($rj) ? ($rj['unit_kerja_id'] ?? '') : ($rj->unit_kerja_id ?? '');
                        $tmtVal = is_array($rj) ? ($rj['tmt_jabatan'] ?? '') : (isset($rj->tmt_jabatan) && $rj->tmt_jabatan ? \Carbon\Carbon::parse($rj->tmt_jabatan)->format('Y-m-d') : '');
                        $noSkVal = is_array($rj) ? ($rj['nomor_sk'] ?? '') : ($rj->nomor_sk ?? '');
                        $tglSkVal = is_array($rj) ? ($rj['tanggal_sk'] ?? '') : (isset($rj->tanggal_sk) && $rj->tanggal_sk ? \Carbon\Carbon::parse($rj->tanggal_sk)->format('Y-m-d') : '');
                        $statusVal = strtolower((string) (is_array($rj) ? ($rj['status'] ?? 'aktif') : ($rj->status ?? 'aktif')));
                        $fileVal = is_object($rj) ? ($rj->file_sk ?? null) : null;
                    @endphp
                    <tr class="jabatan-row" data-index="{{ $index }}">
                        @if($idVal)
                            <input type="hidden" name="riwayat_jabatan[{{ $index }}][id]" value="{{ $idVal }}">
                        @endif
                        <td class="px-3 py-2">
                            <select name="riwayat_jabatan[{{ $index }}][jabatan_id]" class="w-full border rounded px-2 py-1 text-xs">
                                <option value="">-- Pilih Jabatan --</option>
                                @foreach($jabatan as $j)
                                    <option value="{{ $j->id }}" @selected($jabIdVal == $j->id)>{{ $j->nama_jabatan }} @if($j->kelas_jabatan)(Grade {{ $j->kelas_jabatan }})@endif</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="px-3 py-2">
                            <select name="riwayat_jabatan[{{ $index }}][unit_kerja_id]" class="w-full border rounded px-2 py-1 text-xs">
                                <option value="">-- Pilih Unit Kerja --</option>
                                @foreach($unitKerja as $u)
                                    <option value="{{ $u->id }}" @selected($unitIdVal == $u->id)>{{ $u->nama_unit }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="px-3 py-2">
                            <input type="date" name="riwayat_jabatan[{{ $index }}][tmt_jabatan]" value="{{ $tmtVal }}" class="w-full border rounded px-2 py-1 text-xs text-center">
                        </td>
                        <td class="px-3 py-2">
                            <input type="text" name="riwayat_jabatan[{{ $index }}][nomor_sk]" value="{{ $noSkVal }}" class="w-full border rounded px-2 py-1 text-xs" placeholder="Nomor SK">
                        </td>
                        <td class="px-3 py-2">
                            <input type="date" name="riwayat_jabatan[{{ $index }}][tanggal_sk]" value="{{ $tglSkVal }}" class="w-full border rounded px-2 py-1 text-xs text-center">
                        </td>
                        <td class="px-3 py-2">
                            <select name="riwayat_jabatan[{{ $index }}][status]" class="w-full border rounded px-2 py-1 text-xs">
                                <option value="aktif" @selected($statusVal === 'aktif')>Aktif</option>
                                <option value="riwayat" @selected(in_array($statusVal, ['riwayat', 'nonaktif', 'tidak aktif'], true))>Riwayat</option>
                            </select>
                        </td>
                        <td class="px-3 py-2 text-xs">
                            @if($fileVal && $fileVal !== '-')
                                <div class="mb-1 text-slate-500 truncate max-w-xs">
                                    <a href="{{ route('document.preview', ['path' => $fileVal]) }}" target="_blank" class="text-blue-600 underline">Lihat SK</a>
                                </div>
                            @endif
                            <input type="file" name="riwayat_jabatan[{{ $index }}][file_sk]" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs">
                        </td>
                        <td class="px-3 py-2 text-center">
                            <button type="button" class="text-red-600 hover:text-red-800 text-xs remove-jabatan-btn">Hapus</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tbody = document.getElementById('jabatan-tbody');
    const addBtn = document.getElementById('add-jabatan-btn');
    const escapeHtml = (str) => String(str ?? '').replace(/[&<>"']/g, (ch) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    }[ch]));
    const jabatanOptionsData = @js($jabatanOptionsData);
    const unitOptionsData = @js($unitOptionsData);
    const jabatanOptions = jabatanOptionsData.map(j => `<option value="${escapeHtml(j.id)}">${escapeHtml(j.label)}</option>`).join('');
    const unitOptions = unitOptionsData.map(u => `<option value="${escapeHtml(u.id)}">${escapeHtml(u.label)}</option>`).join('');

    if (addBtn && tbody) {
        addBtn.addEventListener('click', function () {
            let maxIndex = -1;
            tbody.querySelectorAll('.jabatan-row').forEach(row => {
                let idx = parseInt(row.getAttribute('data-index'));
                if (idx > maxIndex) {
                    maxIndex = idx;
                }
            });
            const newIndex = maxIndex + 1;

            const tr = document.createElement('tr');
            tr.className = 'jabatan-row';
            tr.setAttribute('data-index', newIndex);
            tr.innerHTML = `
                <td class="px-3 py-2">
                    <select name="riwayat_jabatan[${newIndex}][jabatan_id]" class="w-full border rounded px-2 py-1 text-xs">
                        <option value="">-- Pilih Jabatan --</option>
                        ${jabatanOptions}
                    </select>
                </td>
                <td class="px-3 py-2">
                    <select name="riwayat_jabatan[${newIndex}][unit_kerja_id]" class="w-full border rounded px-2 py-1 text-xs">
                        <option value="">-- Pilih Unit Kerja --</option>
                        ${unitOptions}
                    </select>
                </td>
                <td class="px-3 py-2">
                    <input type="date" name="riwayat_jabatan[${newIndex}][tmt_jabatan]" class="w-full border rounded px-2 py-1 text-xs text-center">
                </td>
                <td class="px-3 py-2">
                    <input type="text" name="riwayat_jabatan[${newIndex}][nomor_sk]" class="w-full border rounded px-2 py-1 text-xs" placeholder="Nomor SK">
                </td>
                <td class="px-3 py-2">
                    <input type="date" name="riwayat_jabatan[${newIndex}][tanggal_sk]" class="w-full border rounded px-2 py-1 text-xs text-center">
                </td>
                <td class="px-3 py-2">
                    <select name="riwayat_jabatan[${newIndex}][status]" class="w-full border rounded px-2 py-1 text-xs">
                        <option value="aktif">Aktif</option>
                        <option value="riwayat">Riwayat</option>
                    </select>
                </td>
                <td class="px-3 py-2">
                    <input type="file" name="riwayat_jabatan[${newIndex}][file_sk]" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs">
                </td>
                <td class="px-3 py-2 text-center">
                    <button type="button" class="text-red-600 hover:text-red-800 text-xs remove-jabatan-btn">Hapus</button>
                </td>
            `;
            tbody.appendChild(tr);
        });

        tbody.addEventListener('click', function (e) {
            if (e.target.classList.contains('remove-jabatan-btn')) {
                const row = e.target.closest('.jabatan-row');
                if (row) {
                    row.remove();
                }
            }
        });
    }
});
</script>
