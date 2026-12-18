@php
    $canManagePenugasan = $canManageKepegawaian ?? (auth()->user()?->hasRole('admin') || auth()->user()?->canAccessExecutiveKepegawaianMenus());
    $kelompokList = ($kelompokPenugasan ?? \App\Models\KelompokPenugasan::orderBy('kategori')->orderBy('urutan')->get())->groupBy('kategori');
    $penugasanSaatIni = isset($pegawai) ? $pegawai->penugasan->keyBy('kelompok_penugasan_id') : collect();
    $oldPenugasan = old('penugasan');
@endphp

<div id="section-penugasan" class="mt-6 border-t pt-6 space-y-4">
    <div>
        <h3 class="text-lg font-semibold text-gray-800">Penugasan &amp; Keanggotaan Unit</h3>
        <p class="text-xs text-gray-500">
            Pilih kelompok/unit tempat bertugas (boleh lebih dari satu) untuk KJFD, Unit Fungsional, dan Laboratorium agar tampil langsung pada Peta Jabatan.
            Penugasan formal <strong>SPMF / GPM</strong> dan <strong>Senat Fakultas</strong> dikelola oleh Administrator / Pengelola Kepegawaian berdasarkan SK. Tidak mengubah hak akses akun.
        </p>
    </div>

    <input type="hidden" name="penugasan_submitted" value="1">

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach(\App\Models\KelompokPenugasan::KATEGORI as $kat => $judul)
            @php
                $itemsKat = $kelompokList[$kat] ?? collect();
                $isDosenOnlyKat = in_array($kat, \App\Models\KelompokPenugasan::DOSEN_ONLY_KATEGORI, true);
                $isAdminOnlyKat = in_array($kat, \App\Models\KelompokPenugasan::ADMIN_ONLY_KATEGORI, true);
                $isReadOnlyKat = $isAdminOnlyKat && !$canManagePenugasan;

                $visibleItems = $itemsKat->map(function ($kel) use ($isReadOnlyKat, $oldPenugasan, $penugasanSaatIni) {
                    $defaultPeran = match($kel->nama) {
                        'Ketua Senat' => 'Ketua',
                        'Sekretaris Senat' => 'Sekretaris',
                        'Kepala / Ketua SPMF', 'GPM S1', 'GPM S2', 'GPM S3', 'GPM NERS' => 'Ketua',
                        default => 'Anggota',
                    };

                    if ($isReadOnlyKat) {
                        $aktif = $penugasanSaatIni->has($kel->id);
                        $peranVal = $penugasanSaatIni[$kel->id]->peran ?? $defaultPeran;
                    } else {
                        $aktif = is_array($oldPenugasan)
                            ? isset($oldPenugasan[$kel->id])
                            : $penugasanSaatIni->has($kel->id);
                        $peranVal = is_array($oldPenugasan)
                            ? ($oldPenugasan[$kel->id]['peran'] ?? $defaultPeran)
                            : ($penugasanSaatIni[$kel->id]->peran ?? $defaultPeran);
                    }

                    return (object) [
                        'kel'      => $kel,
                        'aktif'    => $aktif,
                        'peranVal' => $peranVal,
                    ];
                })->filter(function ($entry) {
                    return ($entry->kel->is_active ?? true) || $entry->aktif;
                })->values();

                $hasCheckedInKat = $visibleItems->contains(fn ($entry) => $entry->aktif);
                $initialCheckedCount = $visibleItems->where('aktif', true)->count();
                $katVisibleExpr = $isDosenOnlyKat ? ($hasCheckedInKat ? 'true' : 'isDosen') : 'true';
            @endphp
            <div x-show="{{ $katVisibleExpr }}" x-cloak
                 x-data="{ activeCount: {{ $initialCheckedCount }} }"
                 class="rounded-xl border border-gray-200 bg-white p-3.5 flex flex-col">
                <div class="flex items-start justify-between gap-2 mb-2.5">
                    <div class="text-xs font-bold text-gray-700 uppercase tracking-wide">{{ $judul }}</div>
                    <div class="flex items-center gap-1 shrink-0">
                        @if($isReadOnlyKat)
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                                Dikelola Admin
                            </span>
                        @endif
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] font-bold border"
                              :class="activeCount > 0 ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200'"
                              x-text="activeCount + ' aktif'"></span>
                    </div>
                </div>

                @if($isDosenOnlyKat && $hasCheckedInKat)
                    <div x-show="!isDosen" x-cloak class="mb-2 rounded-lg bg-amber-50 border border-amber-200 px-2.5 py-1.5 text-[11px] text-amber-800">
                        @if($isReadOnlyKat)
                            Kartu ini tetap ditampilkan karena masih terdapat penugasan lama pada data Anda. Hubungi Admin Kepegawaian untuk penyesuaian berdasarkan SK.
                        @else
                            Kartu ini tetap ditampilkan karena masih terdapat penugasan lama pada pegawai ini. Hapus centang bila tidak lagi relevan.
                        @endif
                    </div>
                @endif

                <div class="space-y-1.5">
                    @forelse($visibleItems as $entry)
                        @php
                            $kel = $entry->kel;
                            $aktif = $entry->aktif;
                            $peranVal = $entry->peranVal;
                        @endphp
                        @if($isReadOnlyKat)
                            <div class="flex items-center justify-between gap-2 rounded-lg border px-2 py-1.5 text-xs {{ $aktif ? 'border-emerald-300 bg-emerald-50/70' : 'border-gray-200 bg-gray-50/80' }} opacity-90">
                                <label class="flex items-center gap-2 min-w-0 cursor-not-allowed">
                                    <input type="checkbox" disabled @checked($aktif)
                                           class="rounded border-gray-300 text-emerald-600 bg-gray-100 cursor-not-allowed">
                                    <span class="font-semibold text-gray-700 truncate">{{ $kel->nama }}</span>
                                    @if(!($kel->is_active ?? true))
                                        <span class="text-[10px] px-1 py-0.5 rounded bg-gray-200 text-gray-600 font-semibold">Nonaktif</span>
                                    @endif
                                    @if($kel->kebutuhan)
                                        <span class="text-[10px] text-gray-400 font-mono">({{ $kel->kebutuhan }} org)</span>
                                    @endif
                                </label>
                                <select disabled
                                        class="border rounded px-1.5 py-0.5 text-[11px] w-28 shrink-0 bg-gray-100 text-gray-600 cursor-not-allowed">
                                    @foreach(\App\Models\PegawaiPenugasan::PERAN as $peran)
                                        <option value="{{ $peran }}" @selected($peranVal === $peran)>{{ $peran }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @else
                            <div x-data="{ on: {{ $aktif ? 'true' : 'false' }} }"
                                 class="flex items-center justify-between gap-2 rounded-lg border px-2 py-1.5 text-xs"
                                 :class="on ? 'border-emerald-300 bg-emerald-50' : 'border-gray-200 bg-gray-50'">
                                <label class="flex items-center gap-2 cursor-pointer min-w-0">
                                    <input type="checkbox" x-model="on"
                                           @change="activeCount = Math.max(0, activeCount + ($event.target.checked ? 1 : -1))"
                                           class="rounded border-gray-300 text-emerald-600">
                                    <span class="font-semibold text-gray-800 truncate">{{ $kel->nama }}</span>
                                    @if(!($kel->is_active ?? true))
                                        <span class="text-[10px] px-1 py-0.5 rounded bg-amber-100 text-amber-800 font-semibold">Nonaktif</span>
                                    @endif
                                    @if($kel->kebutuhan)
                                        <span class="text-[10px] text-gray-400 font-mono">({{ $kel->kebutuhan }} org)</span>
                                    @endif
                                </label>
                                <input type="hidden" name="penugasan[{{ $kel->id }}][kelompok_penugasan_id]" value="{{ $kel->id }}" :disabled="!on || !({{ $katVisibleExpr }})">
                                <select name="penugasan[{{ $kel->id }}][peran]" :disabled="!on || !({{ $katVisibleExpr }})"
                                        class="border rounded px-1.5 py-0.5 text-[11px] w-28 shrink-0">
                                    @foreach(\App\Models\PegawaiPenugasan::PERAN as $peran)
                                        <option value="{{ $peran }}" @selected($peranVal === $peran)>{{ $peran }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    @empty
                        <div class="rounded-lg border border-dashed border-gray-200 bg-gray-50 px-3 py-4 text-center text-xs text-gray-500">
                            Belum ada unit/kelompok aktif pada kategori ini.
                        </div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
</div>
