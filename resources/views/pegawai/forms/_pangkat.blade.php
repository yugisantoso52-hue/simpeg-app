@php
    $pangkatGolonganList = $golonganPns ?? ($golongan ?? collect())->filter(fn ($g) => !method_exists($g, 'isPppk') || !$g->isPppk());
    $oldPangkats = old('riwayat_pangkat', (isset($pegawai) && $pegawai->riwayatPangkat instanceof \Illuminate\Support\Collection) ? $pegawai->riwayatPangkat->all() : []);
    $pangkatList = is_array($oldPangkats) && count($oldPangkats) > 0 ? array_values($oldPangkats) : [null];
    $golonganOptionsData = $pangkatGolonganList->map(fn ($g) => [
        'id' => $g->id,
        'label' => $g->nama_golongan . ' - ' . $g->nama_pangkat,
    ])->values()->all();
@endphp
<div id="section-pangkat" x-show="isPns" x-cloak class="mt-6 border-t pt-6 space-y-4">
    <fieldset x-bind:disabled="!isPns" class="space-y-4 border-0 p-0 m-0 min-w-0">
    <input type="hidden" name="riwayat_pangkat_submitted" value="1">
    <div class="flex justify-between items-center">
        <div>
            <h3 class="text-lg font-semibold text-gray-800">Riwayat Pangkat/Golongan (PNS)</h3>
            <p class="text-xs text-gray-500">Khusus PNS (Golongan Ruang I/a s.d. IV/e). Tidak berlaku untuk PPPK maupun Non-ASN.</p>
        </div>
        <button type="button" id="add-pangkat-btn" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-3 py-1.5 rounded-lg shadow-sm transition">
            + Tambah Riwayat Pangkat
        </button>
    </div>

    <div class="overflow-x-auto rounded-lg border border-gray-200">
        <table class="min-w-full divide-y divide-gray-200 text-sm" id="pangkat-table">
            <thead class="bg-gray-50 text-gray-700 font-medium">
                <tr>
                    <th class="px-3 py-2 text-left w-1/4">Golongan / Pangkat</th>
                    <th class="px-3 py-2 text-center w-36">TMT Pangkat</th>
                    <th class="px-3 py-2 text-left">Nomor SK</th>
                    <th class="px-3 py-2 text-center w-36">Tanggal SK</th>
                    <th class="px-3 py-2 text-center w-28">Status</th>
                    <th class="px-3 py-2 text-left">File SK</th>
                    <th class="px-3 py-2 text-center w-20">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white" id="pangkat-tbody">
                @foreach($pangkatList as $index => $rp)
                    @php
                        $idVal = is_array($rp) ? ($rp['id'] ?? '') : ($rp->id ?? '');
                        $golIdVal = is_array($rp) ? ($rp['golongan_id'] ?? '') : ($rp->golongan_id ?? '');
                        $tmtVal = is_array($rp) ? ($rp['tmt'] ?? '') : (isset($rp->tmt) && $rp->tmt ? \Carbon\Carbon::parse($rp->tmt)->format('Y-m-d') : '');
                        $noSkVal = is_array($rp) ? ($rp['nomor_sk'] ?? '') : ($rp->nomor_sk ?? '');
                        $tglSkVal = is_array($rp) ? ($rp['tanggal_sk'] ?? '') : (isset($rp->tanggal_sk) && $rp->tanggal_sk ? \Carbon\Carbon::parse($rp->tanggal_sk)->format('Y-m-d') : '');
                        $statusVal = strtolower((string) (is_array($rp) ? ($rp['status'] ?? 'aktif') : ($rp->status ?? 'aktif')));
                        $fileVal = is_object($rp) ? ($rp->file_sk ?? null) : null;
                    @endphp
                    <tr class="pangkat-row" data-index="{{ $index }}">
                        @if($idVal)
                            <input type="hidden" name="riwayat_pangkat[{{ $index }}][id]" value="{{ $idVal }}">
                        @endif
                        <td class="px-3 py-2">
                            <select name="riwayat_pangkat[{{ $index }}][golongan_id]" class="w-full border rounded px-2 py-1 text-xs">
                                <option value="">-- Pilih Golongan --</option>
                                @foreach($pangkatGolonganList as $g)
                                    <option value="{{ $g->id }}" @selected($golIdVal == $g->id)>{{ $g->nama_golongan }} - {{ $g->nama_pangkat }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="px-3 py-2">
                            <input type="date" name="riwayat_pangkat[{{ $index }}][tmt]" value="{{ $tmtVal }}" class="w-full border rounded px-2 py-1 text-xs text-center">
                        </td>
                        <td class="px-3 py-2">
                            <input type="text" name="riwayat_pangkat[{{ $index }}][nomor_sk]" value="{{ $noSkVal }}" class="w-full border rounded px-2 py-1 text-xs" placeholder="Nomor SK">
                        </td>
                        <td class="px-3 py-2">
                            <input type="date" name="riwayat_pangkat[{{ $index }}][tanggal_sk]" value="{{ $tglSkVal }}" class="w-full border rounded px-2 py-1 text-xs text-center">
                        </td>
                        <td class="px-3 py-2">
                            <select name="riwayat_pangkat[{{ $index }}][status]" class="w-full border rounded px-2 py-1 text-xs">
                                <option value="aktif" @selected($statusVal === 'aktif')>Aktif</option>
                                <option value="riwayat" @selected(in_array($statusVal, ['riwayat', 'nonaktif'], true))>Riwayat</option>
                            </select>
                        </td>
                        <td class="px-3 py-2 text-xs">
                            @if($fileVal && $fileVal !== '-')
                                <div class="mb-1 text-slate-500 truncate max-w-xs">
                                    <a href="{{ route('document.preview', ['path' => $fileVal]) }}" target="_blank" class="text-blue-600 underline">Lihat SK</a>
                                </div>
                            @endif
                            <input type="file" name="riwayat_pangkat[{{ $index }}][file_sk]" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs">
                        </td>
                        <td class="px-3 py-2 text-center">
                            <button type="button" class="text-red-600 hover:text-red-800 text-xs remove-pangkat-btn">Hapus</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    </fieldset>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tbody = document.getElementById('pangkat-tbody');
    const addBtn = document.getElementById('add-pangkat-btn');
    const escapeHtml = (str) => String(str ?? '').replace(/[&<>"']/g, (ch) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    }[ch]));
    const golonganOptionsData = @js($golonganOptionsData);
    const golonganOptions = golonganOptionsData.map(g => `<option value="${escapeHtml(g.id)}">${escapeHtml(g.label)}</option>`).join('');

    if (addBtn && tbody) {
        addBtn.addEventListener('click', function () {
            let maxIndex = -1;
            tbody.querySelectorAll('.pangkat-row').forEach(row => {
                let idx = parseInt(row.getAttribute('data-index'));
                if (idx > maxIndex) {
                    maxIndex = idx;
                }
            });
            const newIndex = maxIndex + 1;

            const tr = document.createElement('tr');
            tr.className = 'pangkat-row';
            tr.setAttribute('data-index', newIndex);
            tr.innerHTML = `
                <td class="px-3 py-2">
                    <select name="riwayat_pangkat[${newIndex}][golongan_id]" class="w-full border rounded px-2 py-1 text-xs">
                        <option value="">-- Pilih Golongan --</option>
                        ${golonganOptions}
                    </select>
                </td>
                <td class="px-3 py-2">
                    <input type="date" name="riwayat_pangkat[${newIndex}][tmt]" class="w-full border rounded px-2 py-1 text-xs text-center">
                </td>
                <td class="px-3 py-2">
                    <input type="text" name="riwayat_pangkat[${newIndex}][nomor_sk]" class="w-full border rounded px-2 py-1 text-xs" placeholder="Nomor SK">
                </td>
                <td class="px-3 py-2">
                    <input type="date" name="riwayat_pangkat[${newIndex}][tanggal_sk]" class="w-full border rounded px-2 py-1 text-xs text-center">
                </td>
                <td class="px-3 py-2">
                    <select name="riwayat_pangkat[${newIndex}][status]" class="w-full border rounded px-2 py-1 text-xs">
                        <option value="aktif">Aktif</option>
                        <option value="riwayat">Riwayat</option>
                    </select>
                </td>
                <td class="px-3 py-2">
                    <input type="file" name="riwayat_pangkat[${newIndex}][file_sk]" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs">
                </td>
                <td class="px-3 py-2 text-center">
                    <button type="button" class="text-red-600 hover:text-red-800 text-xs remove-pangkat-btn">Hapus</button>
                </td>
            `;
            tbody.appendChild(tr);
        });

        tbody.addEventListener('click', function (e) {
            if (e.target.classList.contains('remove-pangkat-btn')) {
                const row = e.target.closest('.pangkat-row');
                if (row) {
                    row.remove();
                }
            }
        });
    }
});
</script>
