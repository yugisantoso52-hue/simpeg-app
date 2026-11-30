<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-emerald-100 text-emerald-800 border border-emerald-300">
                        Pola Karier &amp; Sistem Merit
                    </span>
                    <span class="text-xs text-gray-500 font-mono">UU No. 20/2023 &bull; PermenPAN-RB No. 3/2020 Bab V</span>
                </div>
                <h1 class="text-2xl font-black text-gray-900 mt-1 flex items-center gap-2">
                    <span>👑</span> Rencana Suksesi Jabatan ASN (Succession Planning)
                </h1>
                <p class="text-xs text-gray-600 mt-0.5">
                    Penetapan dan Pemetaan Calon Pengganti Jabatan Struktural &amp; Fungsional Strategis Berbasis Match Index Standar Anjab
                </p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                {{-- Tombol SOP Rencana Suksesi & Job Matching --}}
                <x-sop-modal title="SOP Rencana Suksesi & Pemetaan Suksesor Jabatan" 
                             buttonLabel="SOP Suksesi" 
                             badge="PermenPAN 3/2020 Bab V" 
                             color="indigo">
                    <div class="space-y-4">
                        <div class="p-3.5 rounded-2xl bg-indigo-50 border border-indigo-200">
                            <h4 class="font-bold text-indigo-950 text-xs mb-1 flex items-center gap-1.5">
                                <x-icon name="crown" class="w-4 h-4 text-indigo-700" />
                                Rencana Suksesi Jabatan Berbasis Merit
                            </h4>
                            <p class="text-indigo-900 text-[11px] leading-relaxed">
                                Rencana Suksesi bertujuan menjamin kesinambungan kepemimpinan dan stabilitas manajemen fakultas dengan menyiapkan ASN bertalenta tinggi untuk menduduki jabatan target strategis tanpa kekosongan jabatan yang berlarut-larut.
                            </p>
                        </div>

                        <div>
                            <h4 class="font-bold text-slate-800 text-xs mb-2 uppercase tracking-wider flex items-center gap-1.5">
                                <span class="w-5 h-5 rounded-full bg-indigo-600 text-white flex items-center justify-center text-[10px]">1</span>
                                Kriteria Calon Suksesor (Talent Pool)
                            </h4>
                            <div class="space-y-2 ps-2 border-l-2 border-indigo-200 text-[11px] text-slate-600">
                                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                                    <strong class="text-slate-800 block text-xs">Prioritas 1 (Kotak IX &amp; VIII)</strong>
                                    Pegawai dengan predikat Kinerja Tinggi &amp; Potensi Tinggi/Sedang. Memenuhi syarat <em>Ready Now</em> (Siap Sekarang).
                                </div>
                                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                                    <strong class="text-slate-800 block text-xs">Prioritas 2 (Kotak VII)</strong>
                                    Pegawai berpotensi tinggi dengan kinerja sedang. Memenuhi syarat <em>Ready with Development</em> (Siap 1–2 Tahun).
                                </div>
                            </div>
                        </div>

                        <div>
                            <h4 class="font-bold text-slate-800 text-xs mb-2 uppercase tracking-wider flex items-center gap-1.5">
                                <span class="w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[10px]">2</span>
                                Formula Job Match Index &amp; Fit Gap
                            </h4>
                            <div class="space-y-1.5 ps-2 border-l-2 border-emerald-200 text-[11px] text-slate-600">
                                <div>&bull; <strong>Bobot Talenta (35%):</strong> Skor kuadran 9-kotak dan rekam jejak.</div>
                                <div>&bull; <strong>Bobot Pendidikan (25%):</strong> Kesesuaian rumpun ilmu keperawatan/kesehatan.</div>
                                <div>&bull; <strong>Bobot Kepangkatan (20%):</strong> Pangkat/golongan minimum jabatan target.</div>
                                <div>&bull; <strong>Bobot Diklat &amp; Pengalaman (20%):</strong> Pelatihan kepemimpinan dan teknis.</div>
                            </div>
                        </div>
                    </div>
                </x-sop-modal>

                <a href="{{ route('manajemen-talenta.sidang-komite.index', ['tahun' => $tahun]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-indigo-600 rounded-xl shadow-2xs hover:bg-indigo-700 transition">
                    <span>⚖️</span> Sidang Komite
                </a>
                <a href="{{ route('manajemen-talenta.index', ['tahun' => $tahun]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 shadow-2xs transition">
                    <span>📊</span> 9-Kotak
                </a>
                <a href="{{ route('anjab.peta-jabatan') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 shadow-2xs transition">
                    <span>🏛️</span> Peta Jabatan
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6 w-full max-w-[1920px] mx-auto px-3 sm:px-6 lg:px-8 xl:px-10 space-y-6">

        @if(session('success'))
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-3">
                <span class="text-xl">✅</span>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm flex items-center gap-3">
                <span class="text-xl">⚠️</span>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        {{-- Filter & Statistik --}}
        <x-enterprise.stat-grid :cols="4">
            <x-enterprise.stat-card
                title="Jabatan Sasaran"
                :value="method_exists($jabatans, 'total') ? $jabatans->total() : $jabatans->count()"
                suffix="Jabatan"
                icon="briefcase"
                color="slate"
                :subtitle="'Rencana Suksesi Tahun ' . $tahun"
            />
            <x-enterprise.stat-card
                title="Prioritas Kritis (Lowong / BUP)"
                :value="$jabatanKritisCount ?? 0"
                suffix="Jabatan"
                icon="alert-triangle"
                color="rose"
                subtitle="Defisit ABK atau Pensiun ≤ 1 Thn"
                :href="route('manajemen-talenta.suksesi.index', array_filter(['tahun' => $tahun, 'unit_kerja_id' => $unitKerjaId, 'prioritas' => ($prioritas ?? '') === 'kritis' ? null : 'kritis']))"
                :active="($prioritas ?? '') === 'kritis'"
            />
            <x-enterprise.stat-card
                title="Total Nominasi Suksesi"
                :value="$totalNominasi"
                suffix="Kandidat"
                icon="crown"
                color="indigo"
                subtitle="Terdaftar dalam Pipeline Suksesi"
            />
            <x-enterprise.stat-card
                title="Siap Sekarang (Ready Now)"
                :value="$readyNowCount"
                suffix="Kandidat"
                icon="check-circle"
                color="emerald"
                subtitle="Memenuhi Syarat SKJ & Anjab"
            />
        </x-enterprise.stat-grid>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5">
            <form method="GET" action="{{ route('manajemen-talenta.suksesi.index') }}" class="flex flex-wrap items-end justify-between gap-4">
                <div class="flex flex-wrap items-center gap-4">
                    <div>
                        <label for="tahun" class="block text-xs font-bold text-gray-700 mb-1">Tahun Rencana Suksesi</label>
                        <select name="tahun" id="tahun" onchange="this.form.submit()" class="text-xs rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 py-1.5 font-semibold">
                            @foreach($availableYears as $y)
                                <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>Tahun {{ $y }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="unit_kerja_id" class="block text-xs font-bold text-gray-700 mb-1">Unit Kerja / Bagian</label>
                        <select name="unit_kerja_id" id="unit_kerja_id" onchange="this.form.submit()" class="text-xs rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 py-1.5 min-w-[220px]">
                            <option value="">Semua Unit Kerja</option>
                            @foreach($unitKerjas as $uk)
                                <option value="{{ $uk->id }}" {{ $unitKerjaId == $uk->id ? 'selected' : '' }}>{{ $uk->nama_unit }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="prioritas" class="block text-xs font-bold text-gray-700 mb-1">Filter Urgensi (ABK &amp; Radar BUP)</label>
                        <select name="prioritas" id="prioritas" onchange="this.form.submit()" class="text-xs rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 py-1.5 min-w-[200px]">
                            <option value="">Semua Jabatan</option>
                            <option value="kritis" {{ ($prioritas ?? '') === 'kritis' ? 'selected' : '' }}>🚨 Kritis (Lowong / Defisit / BUP ≤ 1 Thn)</option>
                            <option value="pensiun" {{ ($prioritas ?? '') === 'pensiun' ? 'selected' : '' }}>⏳ Masuk Radar Pensiun (1–3 Thn)</option>
                            <option value="lowong" {{ ($prioritas ?? '') === 'lowong' ? 'selected' : '' }}>🔴 Lowong / Defisit Formasi ABK</option>
                        </select>
                    </div>
                </div>
            </form>
        </div>

        {{-- Tabel Jabatan Target & Pipeline Suksesor --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="p-4 border-b border-gray-200 bg-slate-50 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-gray-900">Pipeline Rencana Suksesi Jabatan Instansi</h3>
                    <p class="text-[11px] text-gray-500">Pilih jabatan untuk melakukan analisis kesesuaian (Job Matching) dan menetapkan suksesor</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-white border-b border-gray-200 text-slate-700 font-extrabold uppercase text-[11px]">
                            <th class="py-3 px-4 w-12 text-center">No</th>
                            <th class="py-3 px-4">Jabatan Target</th>
                            <th class="py-3 px-4">Unit Kerja</th>
                            <th class="py-3 px-4 text-center">Kelas</th>
                            <th class="py-3 px-4">Pejabat Saat Ini (Inkumben)</th>
                            <th class="py-3 px-4">Kandidat Suksesor Dinominasikan</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($jabatans as $index => $jab)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3 px-4 text-center font-mono text-gray-500">
                                    {{ (method_exists($jabatans, 'firstItem') ? $jabatans->firstItem() : 1) + $index }}
                                </td>
                                <td class="py-3 px-4">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-bold text-gray-900 text-sm">{{ $jab->nama_jabatan }}</span>
                                        @if($jab->is_kritis_suksesi ?? false)
                                            <span class="px-1.5 py-0.2 rounded text-[9px] font-black uppercase bg-rose-600 text-white">Prioritas Kritis</span>
                                        @endif
                                    </div>
                                    <div class="text-[10px] text-gray-500 font-mono mt-0.5">
                                        Kode: {{ $jab->kode_jabatan ?? '-' }}
                                        @if($jab->standarKompetensi)
                                            &bull; <span class="text-indigo-700 font-semibold">SKJ Lv.{{ $jab->standarKompetensi->rata_level_manajerial }}</span>
                                        @endif
                                    </div>
                                    <div class="mt-1 flex flex-wrap items-center gap-1">
                                        @if($jab->analisisJabatan && $jab->analisisJabatan->is_abk_calculated)
                                            <span class="px-1.5 py-0.2 rounded text-[9px] font-bold {{ $jab->selisih_abk < 0 ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-slate-100 text-slate-600' }}">
                                                ABK: B={{ $jab->bezetting_riil }} / K={{ $jab->kebutuhan_abk }} ({{ $jab->analisisJabatan->status_formasi }})
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="text-gray-700 font-medium">
                                        {{ $jab->unitKerja->nama_unit ?? '-' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2 py-0.5 rounded-full font-mono font-bold bg-slate-100 text-slate-800 text-[11px]">
                                        {{ $jab->kelas_jabatan ?? '-' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    @if($jab->pegawai->count() > 0)
                                        @foreach($jab->pegawai as $p)
                                            <div class="font-semibold text-gray-900">{{ $p->nama_lengkap ?? $p->nama }}</div>
                                            <div class="text-[10px] text-gray-500 font-mono">NIP. {{ $p->nip }}</div>
                                        @endforeach
                                        @if(!empty($jab->pensiun_alerts))
                                            @foreach($jab->pensiun_alerts as $pa)
                                                <div class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-300">
                                                    <span>🚨 BUP ≤ 1 Thn ({{ $pa['sisa_bulan'] }} bln — {{ $pa['tgl_pensiun'] }})</span>
                                                </div>
                                            @endforeach
                                        @elseif(($jab->pensiun_3_thn ?? 0) > 0)
                                            <div class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                                <span>⏳ Siaga BUP 1–3 Thn ({{ $jab->pensiun_3_thn }} Org)</span>
                                            </div>
                                        @endif
                                    @else
                                        <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800">
                                            🔴 Lowong (Kosong)
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    @if($jab->successionPlans->count() > 0)
                                        <div class="space-y-1.5">
                                            @foreach($jab->successionPlans as $plan)
                                                <div class="flex items-center justify-between gap-2 p-1.5 rounded-lg bg-slate-50 border border-slate-200 text-[11px]">
                                                    <div class="truncate">
                                                        <span class="font-bold text-slate-900">#{{ $plan->peringkat_prioritas }} {{ $plan->pegawai->nama }}</span>
                                                        <span class="text-[10px] text-slate-500 block">Fit: <b>{{ $plan->match_score }}%</b> &bull; {{ $plan->status_kesiapan }}</span>
                                                    </div>
                                                    <div class="flex items-center gap-1.5 shrink-0">
                                                        <span class="px-2 py-0.2 rounded-full text-[9px] font-bold shrink-0 {{ $plan->isDitetapkanPpk() ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : $plan->kesiapan_badge_class }}">
                                                            {{ $plan->status_nominasi }}
                                                        </span>
                                                        @if(Auth::user()->canManageTalentManagement() && $plan->isDitetapkanPpk())
                                                            @php($executionBlockReason = $plan->getExecutionBlockReason())
                                                            @if(!$executionBlockReason)
                                                                <a href="{{ route('mutasi-pegawai.create', ['succession_plan_id' => $plan->id]) }}"
                                                                   class="px-2 py-0.5 rounded text-[9px] font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs transition"
                                                                   title="Proses Mutasi / Pelantikan Kandidat">
                                                                    🏛️ Proses Mutasi / Pelantikan
                                                                </a>
                                                            @else
                                                                <span class="px-2 py-0.5 rounded text-[9px] font-semibold bg-slate-200 text-slate-600 cursor-help"
                                                                      title="{{ $executionBlockReason }}">
                                                                    🔒 Tertahan
                                                                </span>
                                                            @endif
                                                        @endif
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-gray-400 text-[11px] italic">Belum ada suksesor dinominasikan</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <a href="{{ route('manajemen-talenta.suksesi.jabatan', ['jabatan' => $jab->id, 'tahun' => $tahun]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-xs transition">
                                        <span>🔍</span> Job Matching
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-gray-500">
                                    Tidak ada data jabatan yang ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if(method_exists($jabatans, 'total') && $jabatans->total() > 0)
                <div class="p-4 border-t border-gray-200">
                    {{ $jabatans->links() }}
                </div>
            @endif
        </div>

    </div>
</x-app-layout>
