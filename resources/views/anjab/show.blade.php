<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('anjab.index') }}" class="text-sm text-blue-600 hover:underline">← Kembali ke Daftar Anjab</a>
                    <span class="text-gray-400">/</span>
                    <span class="text-xs font-mono uppercase bg-blue-100 text-blue-800 px-2 py-0.5 rounded font-bold">{{ $anjab->kode_anjab ?? 'ANJAB' }}</span>
                </div>
                <h1 class="text-2xl font-bold text-gray-900 mt-1">
                    {{ $anjab->jabatan?->nama_jabatan ?? 'Dokumen Analisis Jabatan' }}
                </h1>
                <p class="text-sm text-gray-600">
                    Unit: <span class="font-semibold text-gray-800">{{ $anjab->unitKerja?->nama_unit ?? 'Fakultas Keperawatan UNRI' }}</span> |
                    Kelas Jabatan: <span class="font-bold text-amber-700">Grade {{ $anjab->kelas_jabatan ?? $anjab->jabatan?->kelas_jabatan ?? '-' }}</span> |
                    Status: <span class="uppercase text-xs font-bold px-2 py-0.5 rounded-full {{ $anjab->status === 'disetujui' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-700' }}">{{ $anjab->status }}</span>
                </p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                @can('canManageAnjabAbk')
                    <a href="{{ route('anjab.evaluasi-jabatan', $anjab) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-amber-800 bg-amber-50 border border-amber-200 rounded-lg shadow-sm hover:bg-amber-100 transition">
                        <span>⚖️</span> Evaluasi Jabatan (FES)
                    </a>
                @endcan
                <a href="{{ route('abk.edit', $anjab) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white bg-blue-600 rounded-lg shadow hover:bg-blue-700 transition">
                    <span>🧮</span> Butir Tugas ABK
                </a>
                <a href="{{ route('anjab.print', $anjab) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white bg-emerald-600 rounded-lg shadow hover:bg-emerald-700 transition">
                    <span>🖨️</span> Cetak MenPAN-RB
                </a>
                @can('canManageAnjabAbk')
                    <a href="{{ route('anjab.edit', $anjab) }}" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition">
                        <span>✏️</span> Edit
                    </a>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto max-w-5xl space-y-6 sm:px-6 lg:px-8">

            {{-- Flash Messages --}}
            @if(session('success'))
                <div class="rounded-xl border border-green-200 bg-green-50 p-4 text-green-800 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="text-xl">✅</span>
                        <span class="font-medium">{{ session('success') }}</span>
                    </div>
                    <button onclick="this.parentElement.remove()" class="text-green-600 hover:text-green-800">✕</button>
                </div>
            @endif

            {{-- Banner Validasi & Verifikasi Digital Dekanat (Fitur 1) --}}
            <div class="rounded-2xl border p-5 shadow-sm transition {{ $anjab->isVerified() ? 'bg-gradient-to-r from-emerald-50 via-teal-50 to-white border-emerald-300' : 'bg-gradient-to-r from-amber-50 via-orange-50 to-white border-amber-200' }}">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                    <div class="flex items-start gap-3.5">
                        <div class="w-12 h-12 rounded-xl flex items-center justify-center shrink-0 {{ $anjab->isVerified() ? 'bg-emerald-600 text-white shadow-emerald-200 shadow-md' : 'bg-amber-500 text-white shadow-amber-200 shadow-md' }}">
                            @if($anjab->isVerified())
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                            @else
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                            @endif
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-black {{ $anjab->isVerified() ? 'text-emerald-950' : 'text-amber-950' }}">
                                    {{ $anjab->isVerified() ? 'DOKUMEN TELAH DIVERIFIKASI & DISAHKAN DEKANAT FKP UNRI' : 'DOKUMEN DALAM STATUS DRAF PENYUSUNAN' }}
                                </h3>
                                <span class="px-2 py-0.5 text-[10px] font-black rounded-full uppercase tracking-wider {{ $anjab->isVerified() ? 'bg-emerald-200 text-emerald-800' : 'bg-amber-200 text-amber-900' }}">
                                    {{ $anjab->status }}
                                </span>
                            </div>
                            <p class="text-xs {{ $anjab->isVerified() ? 'text-emerald-700' : 'text-amber-700' }} mt-0.5">
                                @if($anjab->isVerified())
                                    Token Keabsahan: <code class="font-mono font-bold bg-emerald-100 text-emerald-900 px-1.5 py-0.5 rounded">{{ $anjab->verification_token }}</code> &bull; Terdaftar di Sistem Informasi Kepegawaian FKP UNRI.
                                @else
                                    Dokumen ini belum disahkan oleh Pimpinan/Dekanat. Silakan periksa kelengkapan 17 butir informasi jabatan sebelum validasi.
                                @endif
                            </p>
                        </div>
                    </div>

                    @if(Auth::user()->canAccessExecutiveKepegawaianMenus())
                        <div class="flex items-center gap-2 shrink-0">
                            @if(!$anjab->isVerified())
                                <form action="{{ route('anjab.verifikasi', $anjab) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin memverifikasi dan mengesahkan dokumen Anjab ini secara digital?')">
                                    @csrf
                                    <input type="hidden" name="action" value="setujui">
                                    <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-emerald-600 rounded-xl hover:bg-emerald-700 shadow-sm transition">
                                        <span>✍️</span> Sahkan Dokumen Digital
                                    </button>
                                </form>
                            @else
                                <form action="{{ route('anjab.verifikasi', $anjab) }}" method="POST" onsubmit="return confirm('Kembalikan status dokumen ke Draft?')">
                                    @csrf
                                    <input type="hidden" name="action" value="draft">
                                    <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-bold text-amber-800 bg-amber-100 border border-amber-300 rounded-xl hover:bg-amber-200 transition">
                                        <span>↺</span> Kembalikan ke Draft
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            {{-- Kartu Ringkasan Formasi & Beban Kerja --}}
            <x-enterprise.stat-grid :cols="4">
                <x-enterprise.stat-card
                    title="Total Butir Tugas"
                    :value="$anjab->uraianTugas->count()"
                    suffix="Tugas Pokok"
                    icon="clipboard-list"
                    color="slate"
                />
                <x-enterprise.stat-card
                    title="Jam Kerja Efektif (JKE)"
                    :value="$anjab->total_jam_beban"
                    :decimals="1"
                    suffix="Jam/Tahun"
                    icon="clock"
                    color="blue"
                />
                <x-enterprise.stat-card
                    title="Kebutuhan Pegawai (ABK)"
                    :value="$anjab->kebutuhan_pegawai"
                    :suffix="$anjab->is_abk_calculated ? ('≈ ' . $anjab->formasi_pembulatan . ' Orang') : 'Belum Dihitung ABK'"
                    icon="users"
                    color="indigo"
                />
                <x-enterprise.stat-card
                    title="Bezetting (Pegawai Riil)"
                    :value="$anjab->bezetting"
                    suffix="Orang"
                    icon="user-check"
                    :color="$anjab->status_color"
                    :trend="$anjab->status_formasi"
                    :trendDirection="!$anjab->is_abk_calculated ? 'neutral' : ($anjab->selisih_formasi < 0 ? 'down' : ($anjab->selisih_formasi > 0 ? 'neutral' : 'up'))"
                />
            </x-enterprise.stat-grid>

            {{-- Konten Formulir 17 Butir Standar PermenPAN-RB No. 1/2020 --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                    <h2 class="font-bold text-gray-800 text-base">INFORMASI JABATAN (PERMENPAN-RB NO. 1 TAHUN 2020)</h2>
                    <span class="text-xs font-mono text-gray-500">Standar BKN No. 12/2011</span>
                </div>

                <div class="divide-y divide-gray-100 text-sm">

                    {{-- 1. Nama Jabatan --}}
                    <div class="p-6 grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div class="font-bold text-gray-700">1. Nama Jabatan</div>
                        <div class="md:col-span-3 text-gray-900 font-semibold">{{ $anjab->jabatan?->nama_jabatan ?? '-' }} (Kode: {{ $anjab->kode_anjab ?? $anjab->jabatan?->kode_jabatan ?? '-' }})</div>
                    </div>

                    {{-- 2. Unit Kerja --}}
                    <div class="p-6 grid grid-cols-1 md:grid-cols-4 gap-4 bg-gray-50/50">
                        <div class="font-bold text-gray-700">2. Unit Kerja</div>
                        <div class="md:col-span-3 text-gray-900">
                            <div><strong>Satuan Kerja:</strong> Fakultas Keperawatan Universitas Riau</div>
                            <div><strong>Unit Pelaksana:</strong> {{ $anjab->unitKerja?->nama_unit ?? '-' }}</div>
                        </div>
                    </div>

                    {{-- 3. Ikhtisar Jabatan --}}
                    <div class="p-6 grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div class="font-bold text-gray-700">3. Ikhtisar Jabatan</div>
                        <div class="md:col-span-3 text-gray-800 leading-relaxed">
                            {{ $anjab->ikhtisar_jabatan ?? '-' }}
                        </div>
                    </div>

                    {{-- 4. Kualifikasi Jabatan --}}
                    <div class="p-6 grid grid-cols-1 md:grid-cols-4 gap-4 bg-gray-50/50">
                        <div class="font-bold text-gray-700">4. Kualifikasi Jabatan</div>
                        <div class="md:col-span-3 space-y-2 text-gray-800">
                            <div><strong class="text-gray-700">a. Pendidikan Formal:</strong> {{ $anjab->kualifikasi_pendidikan ?? '-' }}</div>
                            <div><strong class="text-gray-700">b. Diklat / Pelatihan:</strong> {{ $anjab->kualifikasi_pelatihan ?? '-' }}</div>
                            <div><strong class="text-gray-700">c. Pengalaman Kerja:</strong> {{ $anjab->kualifikasi_pengalaman ?? '-' }}</div>
                        </div>
                    </div>

                    {{-- 5. Tugas Pokok & Analisis Beban Kerja --}}
                    <div class="p-6 space-y-3">
                        <div class="flex items-center justify-between">
                            <div class="font-bold text-gray-700">5. Tugas Pokok & Perhitungan Beban Kerja (ABK)</div>
                            <a href="{{ route('abk.edit', $anjab) }}" class="text-xs text-blue-600 font-semibold hover:underline">
                                ✏️ Kelola Rincian Tugas
                            </a>
                        </div>
                        <div class="overflow-x-auto border border-gray-200 rounded-lg">
                            <table class="w-full text-xs text-left">
                                <thead class="bg-gray-100 font-bold text-gray-700 uppercase">
                                    <tr>
                                        <th class="p-2.5 text-center">No</th>
                                        <th class="p-2.5">Uraian Tugas Pokok</th>
                                        <th class="p-2.5 text-center">Satuan Hasil</th>
                                        <th class="p-2.5 text-center">Waktu Penyelesaian</th>
                                        <th class="p-2.5 text-center">Beban 1 Tahun</th>
                                        <th class="p-2.5 text-center">Waktu Beban (Menit)</th>
                                        <th class="p-2.5 text-center">Kebutuhan Pegawai</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    @forelse($anjab->uraianTugas as $i => $t)
                                        <tr class="hover:bg-gray-50">
                                            <td class="p-2.5 text-center font-medium text-gray-500">{{ $i + 1 }}</td>
                                            <td class="p-2.5 font-medium text-gray-900">{{ $t->uraian_tugas }}</td>
                                            <td class="p-2.5 text-center">{{ $t->satuan_hasil }}</td>
                                            <td class="p-2.5 text-center font-mono">{{ $t->norma_waktu_menit }} Menit</td>
                                            <td class="p-2.5 text-center font-mono">{{ $t->volume_1_tahun }}</td>
                                            <td class="p-2.5 text-center font-mono">{{ number_format($t->waktu_beban_menit) }}</td>
                                            <td class="p-2.5 text-center font-mono font-bold text-blue-700">{{ $t->kebutuhan_pegawai }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="p-6 text-center text-gray-500">
                                                Belum ada butir tugas. Klik "Kelola Rincian Tugas" untuk menambahkan.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                @if($anjab->uraianTugas->isNotEmpty())
                                    <tfoot class="bg-blue-50 font-bold text-gray-800">
                                        <tr>
                                            <td colspan="5" class="p-2.5 text-right uppercase">Total Jam Kerja Efektif & Kebutuhan Formasi:</td>
                                            <td class="p-2.5 text-center font-mono text-blue-900">{{ number_format($anjab->total_waktu_beban_menit) }} Menit ({{ $anjab->total_jam_beban }} Jam)</td>
                                            <td class="p-2.5 text-center font-mono text-blue-900 text-sm font-black">{{ $anjab->kebutuhan_pegawai }} ≈ {{ $anjab->formasi_pembulatan }} Orang</td>
                                        </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </div>
                    </div>

                    {{-- 6, 7 & Hasil Kerja --}}
                    <div class="p-6 grid grid-cols-1 md:grid-cols-3 gap-6 bg-gray-50/50">
                        <div>
                            <div class="font-bold text-gray-700 mb-2">6. Bahan Kerja</div>
                            <div class="text-gray-800 whitespace-pre-line bg-white p-3 rounded border border-gray-200 text-xs">
                                {{ $anjab->bahan_kerja ?? 'Belum diisi.' }}
                            </div>
                        </div>
                        <div>
                            <div class="font-bold text-gray-700 mb-2">7. Perangkat / Alat Kerja</div>
                            <div class="text-gray-800 whitespace-pre-line bg-white p-3 rounded border border-gray-200 text-xs">
                                {{ $anjab->perangkat_kerja ?? 'Belum diisi.' }}
                            </div>
                        </div>
                        <div>
                            <div class="font-bold text-gray-700 mb-2">7b. Hasil Kerja (Output Jabatan)</div>
                            <div class="text-gray-800 whitespace-pre-line bg-white p-3 rounded border border-gray-200 text-xs">
                                {{ $anjab->hasil_kerja ?? ($anjab->uraianTugas->isNotEmpty() ? $anjab->uraianTugas->pluck('satuan_hasil')->unique()->implode("\n") : 'Belum diisi.') }}
                            </div>
                        </div>
                    </div>

                    {{-- 8 & 9. Tanggung Jawab & Wewenang --}}
                    <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <div class="font-bold text-gray-700 mb-2">8. Tanggung Jawab</div>
                            <div class="text-gray-800 whitespace-pre-line bg-gray-50 p-3 rounded border border-gray-200 text-xs">
                                {{ $anjab->tanggung_jawab ?? 'Belum diisi.' }}
                            </div>
                        </div>
                        <div>
                            <div class="font-bold text-gray-700 mb-2">9. Wewenang</div>
                            <div class="text-gray-800 whitespace-pre-line bg-gray-50 p-3 rounded border border-gray-200 text-xs">
                                {{ $anjab->wewenang ?? 'Belum diisi.' }}
                            </div>
                        </div>
                    </div>

                    {{-- 10, 11, 12. Korelasi, Lingkungan & Resiko --}}
                    <div class="p-6 grid grid-cols-1 md:grid-cols-3 gap-4 bg-gray-50/50">
                        <div>
                            <div class="font-bold text-gray-700 mb-1">10. Korelasi Jabatan</div>
                            <div class="text-xs text-gray-800 whitespace-pre-line bg-white p-2.5 rounded border border-gray-200">
                                {{ $anjab->korelasi_jabatan ?? 'Belum diisi.' }}
                            </div>
                        </div>
                        <div>
                            <div class="font-bold text-gray-700 mb-1">11. Kondisi Lingkungan</div>
                            <div class="text-xs text-gray-800 whitespace-pre-line bg-white p-2.5 rounded border border-gray-200">
                                {{ $anjab->kondisi_lingkungan ?? 'Belum diisi.' }}
                            </div>
                        </div>
                        <div>
                            <div class="font-bold text-gray-700 mb-1">12. Resiko Bahaya</div>
                            <div class="text-xs text-gray-800 whitespace-pre-line bg-white p-2.5 rounded border border-gray-200">
                                {{ $anjab->resiko_bahaya ?? 'Belum diisi.' }}
                            </div>
                        </div>
                    </div>

                    {{-- 13. Syarat Jabatan --}}
                    <div class="p-6 space-y-3">
                        <div class="font-bold text-gray-700">13. Syarat Jabatan (Kompetensi Psikologis & Fisik)</div>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 text-xs">
                            <div class="p-2.5 bg-gray-50 rounded border border-gray-200">
                                <span class="font-semibold text-gray-600 block">Keterampilan Kerja:</span>
                                {{ $anjab->syarat_keterampilan ?? '-' }}
                            </div>
                            <div class="p-2.5 bg-gray-50 rounded border border-gray-200">
                                <span class="font-semibold text-gray-600 block">Bakat Kerja:</span>
                                {{ $anjab->syarat_bakat ?? '-' }}
                            </div>
                            <div class="p-2.5 bg-gray-50 rounded border border-gray-200">
                                <span class="font-semibold text-gray-600 block">Temperamen Kerja:</span>
                                {{ $anjab->syarat_temperamen ?? '-' }}
                            </div>
                            <div class="p-2.5 bg-gray-50 rounded border border-gray-200">
                                <span class="font-semibold text-gray-600 block">Minat Kerja:</span>
                                {{ $anjab->syarat_minat ?? '-' }}
                            </div>
                            <div class="p-2.5 bg-gray-50 rounded border border-gray-200">
                                <span class="font-semibold text-gray-600 block">Upaya Fisik:</span>
                                {{ $anjab->syarat_upaya_fisik ?? '-' }}
                            </div>
                            <div class="p-2.5 bg-gray-50 rounded border border-gray-200">
                                <span class="font-semibold text-gray-600 block">Kondisi Fisik:</span>
                                {{ $anjab->kondisi_fisik ?? '-' }}
                            </div>
                        </div>
                    </div>

                    {{-- 14 & 15. Prestasi & Kelas Jabatan --}}
                    <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-4 bg-gray-50/50">
                        <div>
                            <div class="font-bold text-gray-700 mb-1">14. Prestasi Kerja yang Diharapkan</div>
                            <div class="text-xs text-gray-800">{{ $anjab->prestasi_diharapkan ?? '-' }}</div>
                        </div>
                        <div>
                            <div class="font-bold text-gray-700 mb-1">15. Kelas Jabatan (Job Grading FES)</div>
                            <div class="text-sm font-bold text-amber-700">
                                Grade {{ $anjab->kelas_jabatan ?? $anjab->jabatan?->kelas_jabatan ?? '-' }}
                                @if($anjab->fes_total_poin)
                                    <span class="ml-1.5 text-xs font-mono font-semibold text-amber-800 bg-amber-100 px-2 py-0.5 rounded-full">
                                        {{ number_format($anjab->fes_total_poin, 0, ',', '.') }} Poin FES
                                    </span>
                                @endif
                            </div>
                            @if($anjab->catatan_evaluasi)
                                <div class="mt-1 text-xs text-gray-600 italic">"{{ $anjab->catatan_evaluasi }}"</div>
                            @endif
                        </div>
                    </div>

                    {{-- 16. Standar Kompetensi Jabatan (SKJ - PermenPAN-RB No. 38 Tahun 2017) --}}
                    @php
                        $skj = $anjab->jabatan?->standarKompetensi;
                        $manajerialMeta = \App\Models\StandarKompetensiJabatan::KOMPETENSI_MANAJERIAL_LIST;
                    @endphp
                    <div class="p-6 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <div class="font-bold text-gray-800">16. Standar Kompetensi Jabatan (SKJ — PermenPAN-RB No. 38 Tahun 2017 &amp; UU No. 20/2023)</div>
                                <div class="text-xs text-gray-500">
                                    Klasifikasi: <span class="font-semibold text-indigo-700">{{ $skj?->kategori_jabatan_asn ?? 'Jabatan Pelaksana' }}</span>
                                    &bull; Min. Pendidikan: <b>{{ $skj?->min_pendidikan ?? 'S-1/D-IV' }}</b>
                                    &bull; Min. Pangkat PNS: <b>{{ $skj?->min_pangkat_pns ?? 'III/a' }}</b> / PPPK: <b>Gol. {{ $skj?->min_golongan_pppk ?? 'IX' }}</b>
                                    @if($skj?->min_jafung_dosen)
                                        &bull; Min. Jafung Dosen: <b>{{ $skj->min_jafung_dosen }}</b>
                                    @endif
                                </div>
                            </div>
                            @if($anjab->jabatan_id && Auth::user()->canManageAnjabAbk())
                                <a href="{{ route('anjab.skj.edit', $anjab->jabatan_id) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-indigo-700 bg-indigo-50 border border-indigo-200 rounded-lg hover:bg-indigo-100 transition shrink-0">
                                    <span>🛡️</span> Atur Level SKJ (1–5)
                                </a>
                            @endif
                        </div>

                        @if($skj)
                            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-2.5 text-xs">
                                @foreach($manajerialMeta as $col => $m)
                                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                                        <span class="font-semibold text-gray-700 truncate pr-1" title="{{ $m['nama'] }}">{{ $m['kode'] }} {{ $m['nama'] }}</span>
                                        <span class="px-2 py-0.5 rounded-full font-black text-[10px] bg-indigo-100 text-indigo-800 shrink-0">Lv. {{ $skj->$col }}</span>
                                    </div>
                                @endforeach
                                <div class="p-2.5 rounded-xl bg-teal-50/70 border border-teal-200 flex items-center justify-between">
                                    <span class="font-semibold text-teal-900 truncate pr-1">SK.01 Perekat Bangsa</span>
                                    <span class="px-2 py-0.5 rounded-full font-black text-[10px] bg-teal-100 text-teal-800 shrink-0">Lv. {{ $skj->lvl_perekat_bangsa }}</span>
                                </div>
                                <div class="p-2.5 rounded-xl bg-blue-50/70 border border-blue-200 flex items-center justify-between">
                                    <span class="font-semibold text-blue-900 truncate pr-1">T.01 Teknis Bidang</span>
                                    <span class="px-2 py-0.5 rounded-full font-black text-[10px] bg-blue-100 text-blue-800 shrink-0">Lv. {{ $skj->lvl_teknis }}</span>
                                </div>
                            </div>
                            @if($skj->indikator_kompetensi_teknis)
                                <div class="p-3 rounded-xl bg-blue-50/40 border border-blue-100 text-xs text-gray-700">
                                    <strong class="text-blue-900">Indikator Kompetensi Teknis:</strong> {{ $skj->indikator_kompetensi_teknis }}
                                </div>
                            @endif
                        @endif
                    </div>

                    {{-- Pemangku Jabatan Aktif (Sinkronisasi Data Kepegawaian) --}}
                    @php
                        $pemangkuList = $pegawaiAktifList ?? $anjab->pegawaiAktif()->loadMissing(['unitKerja', 'golongan']);
                    @endphp
                    <div class="p-6 space-y-3 bg-blue-50/20">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <div class="font-bold text-gray-800">Pemangku Jabatan Aktif — Data Kepegawaian (Bezetting: {{ $pemangkuList->count() }} Orang)</div>
                                <div class="text-xs text-gray-500">Daftar ASN aktif di Data Kepegawaian yang menduduki jabatan ini &amp; menjadi sumber perhitungan ABK serta Peta Jabatan Digital.</div>
                            </div>
                            <a href="{{ route('anjab.peta-jabatan') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-blue-700 bg-blue-50 border border-blue-200 rounded-lg hover:bg-blue-100 transition shrink-0">
                                <span>🏛️</span> Lihat di Peta Jabatan
                            </a>
                        </div>

                        @if($pemangkuList->isNotEmpty())
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2.5 text-xs">
                                @foreach($pemangkuList as $pemangku)
                                    <a href="{{ route('pegawai.show', $pemangku->id) }}" class="p-2.5 rounded-xl bg-white border border-gray-200 hover:border-blue-300 hover:bg-blue-50/40 transition flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="font-bold text-gray-900 truncate">{{ $pemangku->nama_lengkap }}</div>
                                            <div class="text-[11px] font-mono text-gray-500">NIP. {{ $pemangku->nip }}</div>
                                            <div class="text-[10.5px] text-blue-700 truncate mt-0.5">
                                                {{ $pemangku->unitKerja?->nama_unit ?? 'Fakultas Keperawatan' }}
                                                @if($pemangku->golongan)
                                                    &bull; {{ $pemangku->golongan->kode_golongan ?? $pemangku->golongan->nama_golongan }}
                                                @endif
                                            </div>
                                        </div>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 shrink-0">Aktif ➔</span>
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs">
                                Belum terdapat pegawai aktif dengan jabatan induk ini di Data Kepegawaian (Lowong / Menunggu Penempatan atau Penetapan SK).
                            </div>
                        @endif
                    </div>

                    {{-- Dokumen Pendukung Anjab --}}
                    <div class="p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <div class="font-bold text-gray-700 mb-0.5">Lampiran Dokumen Pendukung Anjab</div>
                            @if($anjab->file_dokumen)
                                <a href="{{ asset('storage/' . $anjab->file_dokumen) }}" target="_blank" class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-600 hover:underline mt-1">
                                    <span>📄</span> Lihat / Unduh Dokumen Pendukung Tersimpan
                                </a>
                            @else
                                <div class="text-xs text-gray-500">Belum ada berkas PDF/Word pendukung yang diunggah.</div>
                            @endif
                        </div>
                        @can('canManageAnjabAbk')
                            <form action="{{ route('anjab.upload-doc', $anjab) }}" method="POST" enctype="multipart/form-data" class="flex items-center gap-2">
                                @csrf
                                <input type="file" name="file_dokumen" accept=".pdf,.doc,.docx" required class="text-xs text-gray-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                                <button type="submit" class="px-3 py-1.5 text-xs font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition shrink-0">
                                    Unggah
                                </button>
                            </form>
                        @endcan
                    </div>

                </div>
            </div>

        </div>
    </div>
</x-app-layout>
