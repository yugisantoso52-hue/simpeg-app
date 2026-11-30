<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 flex items-center gap-2">
                    <span>🛡️</span> Standar Kompetensi Jabatan (SKJ ASN)
                </h1>
                <p class="text-sm text-gray-600">
                    Matriks 8 Kompetensi Manajerial, 1 Sosial Kultural &amp; Teknis (Level 1–5) sesuai PermenPAN-RB No. 38 Tahun 2017 &amp; UU No. 20 Tahun 2023
                </p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <a href="{{ route('anjab.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-xl shadow-2xs hover:bg-gray-50 transition">
                    <span>📑</span> Katalog Anjab
                </a>
                <a href="{{ route('manajemen-talenta.suksesi.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-indigo-600 rounded-xl shadow-2xs hover:bg-indigo-700 transition">
                    <span>🎯</span> Rencana Suksesi &amp; Job Matching
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="w-full max-w-[1920px] mx-auto space-y-6 px-3 sm:px-6 lg:px-8 xl:px-10">

            @if(session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800 flex items-center justify-between text-xs font-semibold">
                    <span>✅ {{ session('success') }}</span>
                    <button onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800">✕</button>
                </div>
            @endif

            {{-- 4 Kartu Statistik SKJ --}}
            <x-enterprise.stat-grid :cols="4">
                <x-enterprise.stat-card
                    title="Total Profil SKJ"
                    :value="$totalSkj"
                    suffix="Jabatan"
                    subtitle="PermenPAN-RB No. 38/2017"
                    icon="shield-check"
                    color="indigo"
                />
                <x-enterprise.stat-card
                    title="Manajerial & Tugas Tambahan"
                    :value="$totalManajerial"
                    suffix="Jabatan"
                    subtitle="Level Kompetensi 3 - 4"
                    icon="crown"
                    color="amber"
                />
                <x-enterprise.stat-card
                    title="Jabatan Fungsional"
                    :value="$totalFungsional"
                    suffix="Jabatan"
                    subtitle="Dosen & Fungsional Tendik"
                    icon="graduation-cap"
                    color="blue"
                />
                <x-enterprise.stat-card
                    title="Jabatan Pelaksana"
                    :value="$totalPelaksana"
                    suffix="Jabatan"
                    subtitle="Level Kompetensi 1 - 2"
                    icon="users"
                    color="teal"
                />
            </x-enterprise.stat-grid>

            {{-- Filter --}}
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4">
                <form method="GET" action="{{ route('anjab.skj.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Cari Jabatan</label>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Nama atau kode jabatan..." class="w-full text-xs rounded-xl border-gray-300">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Unit Kerja</label>
                        <select name="unit_kerja_id" class="w-full text-xs rounded-xl border-gray-300">
                            <option value="">Semua Unit Kerja</option>
                            @foreach($unitKerjas as $u)
                                <option value="{{ $u->id }}" {{ request('unit_kerja_id') == $u->id ? 'selected' : '' }}>{{ $u->nama_unit }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Klasifikasi UU 20/2023</label>
                        <select name="kategori" class="w-full text-xs rounded-xl border-gray-300">
                            <option value="">Semua Kategori ASN</option>
                            @foreach($kategoriOptions as $kat)
                                <option value="{{ $kat }}" {{ request('kategori') === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end gap-2">
                        <button type="submit" class="px-4 py-2 text-xs font-bold text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 transition">
                            Filter SKJ
                        </button>
                        <a href="{{ route('anjab.skj.index') }}" class="px-4 py-2 text-xs font-semibold text-gray-600 bg-gray-100 rounded-xl hover:bg-gray-200 transition">
                            Reset
                        </a>
                    </div>
                </form>
            </div>

            {{-- Tabel Matriks SKJ --}}
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 bg-gray-50/80 border-b border-gray-200 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-black text-gray-900 uppercase tracking-wider">Matriks Standar Kompetensi Jabatan (PermenPAN-RB No. 38 Tahun 2017)</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Digunakan sebagai acuan otomatis Job Person Match (JPM) pada Perencanaan Suksesi &amp; Evaluasi Asesmen Kompetensi.</p>
                    </div>
                    <span class="text-xs font-mono font-bold text-indigo-800 bg-indigo-100 px-2.5 py-1 rounded-lg">
                        {{ $jabatans->total() }} Jabatan
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs divide-y divide-gray-200">
                        <thead class="bg-slate-50 text-gray-600 font-black uppercase text-[10px] tracking-wider">
                            <tr>
                                <th class="px-4 py-3 text-center w-10">No</th>
                                <th class="px-4 py-3">Jabatan &amp; Klasifikasi UU 20/2023</th>
                                <th class="px-3 py-3 text-center">Grade</th>
                                <th class="px-3 py-3 text-center">Bezetting</th>
                                <th class="px-3 py-3 text-center">Manajerial (8 Aspek)</th>
                                <th class="px-3 py-3 text-center">Sosial Kultural</th>
                                <th class="px-3 py-3 text-center">Teknis Bidang</th>
                                <th class="px-3 py-3 text-center">Syarat Pendidikan &amp; Jafung</th>
                                <th class="px-3 py-3 text-center">Min. Pangkat (PNS / PPPK)</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-gray-800">
                            @forelse($jabatans as $idx => $item)
                                @php
                                    $skj = $item->standarKompetensi;
                                @endphp
                                <tr class="hover:bg-indigo-50/30 transition">
                                    <td class="px-4 py-3 text-center font-mono text-gray-400">{{ $jabatans->firstItem() + $idx }}</td>
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-gray-900">{{ $item->nama_jabatan }}</div>
                                        <div class="text-[11px] text-gray-500 mt-0.5">{{ $item->unitKerja?->nama_unit ?? 'Fakultas Keperawatan' }}</div>
                                        <span class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                            {{ $skj?->kategori_jabatan_asn ?? 'Jabatan Pelaksana' }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-3 text-center">
                                        <span class="px-2 py-0.5 rounded font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                            {{ $item->kelas_jabatan ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-3 text-center whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ ($item->pegawai_aktif_count ?? 0) > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                                            {{ $item->pegawai_aktif_count ?? 0 }} Org
                                        </span>
                                    </td>
                                    <td class="px-3 py-3 text-center">
                                        @if($skj)
                                            <span class="px-2 py-0.5 rounded-full font-black text-indigo-800 bg-indigo-100">
                                                Level {{ $skj->rata_level_manajerial }}
                                            </span>
                                            <div class="text-[10px] text-gray-500 mt-1 font-mono" title="M1 Integritas, M2 Kerjasama, M3 Komunikasi, M4 Hasil, M5 Pelayanan, M6 Pengembangan, M7 Perubahan, M8 Keputusan">
                                                [{{ $skj->lvl_integritas }}-{{ $skj->lvl_kerjasama }}-{{ $skj->lvl_komunikasi }}-{{ $skj->lvl_orientasi_hasil }}-{{ $skj->lvl_pelayanan_publik }}-{{ $skj->lvl_pengembangan_diri }}-{{ $skj->lvl_mengelola_perubahan }}-{{ $skj->lvl_pengambilan_keputusan }}]
                                            </div>
                                        @else
                                            <span class="text-gray-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-center">
                                        <span class="px-2 py-0.5 rounded-full font-bold bg-teal-100 text-teal-800">
                                            Level {{ $skj?->lvl_perekat_bangsa ?? 2 }}
                                        </span>
                                        <div class="text-[10px] text-gray-500 mt-0.5">Perekat Bangsa</div>
                                    </td>
                                    <td class="px-3 py-3 text-center">
                                        <span class="px-2 py-0.5 rounded-full font-bold bg-blue-100 text-blue-800">
                                            Level {{ $skj?->lvl_teknis ?? 2 }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-3 text-center">
                                        <div class="font-bold text-gray-900">{{ $skj?->min_pendidikan ?? 'S-1/D-IV' }}</div>
                                        @if($skj?->min_jafung_dosen)
                                            <span class="inline-block mt-0.5 px-1.5 py-0.2 rounded text-[10px] font-semibold bg-purple-50 text-purple-700 border border-purple-200">
                                                Min. {{ $skj->min_jafung_dosen }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-center font-mono">
                                        <span class="font-bold text-emerald-800">PNS: {{ $skj?->min_pangkat_pns ?? 'III/a' }}</span>
                                        <span class="block text-[10px] text-sky-700">PPPK: Gol. {{ $skj?->min_golongan_pppk ?? 'IX' }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-right space-x-1 whitespace-nowrap">
                                        @can('canManageAnjabAbk')
                                            <a href="{{ route('anjab.skj.edit', $item) }}" class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 transition">
                                                ✏️ Atur SKJ
                                            </a>
                                        @endcan
                                        @if($item->analisisJabatan)
                                            <a href="{{ route('anjab.show', $item->analisisJabatan) }}" class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-lg bg-white text-gray-700 border border-gray-300 hover:bg-gray-50 transition" title="Lihat Dokumen Anjab">
                                                📑 Anjab
                                            </a>
                                            <a href="{{ route('abk.edit', $item->analisisJabatan) }}" class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-lg bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-100 transition" title="Rincian Beban Kerja ABK">
                                                🧮 ABK
                                            </a>
                                        @elseif(Auth::user()->canManageAnjabAbk())
                                            <a href="{{ route('anjab.create', ['jabatan_id' => $item->id]) }}" class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 transition" title="Buat Dokumen Anjab">
                                                ➕ Anjab
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="px-6 py-10 text-center text-gray-500">Tidak ada data Standar Kompetensi Jabatan yang sesuai filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($jabatans->total() > 0)
                    <div class="p-4 border-t border-gray-200">
                        {{ $jabatans->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
