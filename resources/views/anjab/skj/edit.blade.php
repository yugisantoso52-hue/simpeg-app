<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <a href="{{ route('anjab.skj.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">&larr; Kembali ke Katalog SKJ</a>
                <h1 class="text-2xl font-bold text-gray-900 mt-1">
                    Atur Standar Kompetensi Jabatan (SKJ): {{ $jabatan->nama_jabatan }}
                </h1>
                <p class="text-xs text-gray-600">
                    Unit Kerja: <b>{{ $jabatan->unitKerja?->nama_unit ?? 'Fakultas Keperawatan UNRI' }}</b> &bull; Kelas Jabatan: <b>Grade {{ $jabatan->kelas_jabatan ?? '-' }}</b> &bull; Acuan: PermenPAN-RB No. 38 Tahun 2017 &amp; UU No. 20 Tahun 2023
                </p>
            </div>
        </div>
    </x-slot>

    <div class="py-6 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <form method="POST" action="{{ route('anjab.skj.update', $jabatan) }}" class="space-y-6 bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
            @csrf
            @method('PUT')

            {{-- 1. Klasifikasi Jabatan UU No. 20/2023 --}}
            <div class="border-b border-gray-200 pb-5">
                <h2 class="text-sm font-black text-gray-900 uppercase tracking-wider mb-3">1. Klasifikasi Jabatan ASN (UU No. 20 Tahun 2023)</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Kode Dokumen SKJ</label>
                        <input type="text" name="kode_skj" value="{{ old('kode_skj', $skj->kode_skj) }}" class="w-full text-xs rounded-xl border-gray-300">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Kategori Jabatan ASN <span class="text-rose-500">*</span></label>
                        <select name="kategori_jabatan_asn" required class="w-full text-xs rounded-xl border-gray-300">
                            @foreach($kategoriOptions as $kat)
                                <option value="{{ $kat }}" {{ old('kategori_jabatan_asn', $skj->kategori_jabatan_asn) === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            {{-- 2. Delapan (8) Kompetensi Manajerial (Level 1-5) --}}
            <div class="border-b border-gray-200 pb-5">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-sm font-black text-gray-900 uppercase tracking-wider">2. Standar Level 8 Kompetensi Manajerial (PermenPAN-RB 38/2017)</h2>
                    <span class="text-[11px] text-gray-500">Skala Level 1 (Dasar) s.d. Level 5 (Pakar/Kebijakan)</span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($kompetensiList as $field => $meta)
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="flex items-center justify-between mb-1">
                                <label class="text-xs font-bold text-gray-800">{{ $meta['kode'] }} - {{ $meta['nama'] }}</label>
                                <span class="text-[10px] font-mono text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded border border-indigo-200">Level 1–5</span>
                            </div>
                            <p class="text-[11px] text-gray-500 mb-2">{{ $meta['deskripsi'] }}</p>
                            <select name="{{ $field }}" class="w-full text-xs rounded-lg border-gray-300">
                                @for($lvl = 1; $lvl <= 5; $lvl++)
                                    <option value="{{ $lvl }}" {{ (int) old($field, $skj->$field) === $lvl ? 'selected' : '' }}>
                                        Level {{ $lvl }} {{ $lvl === 1 ? '(Awareness / Paham)' : ($lvl === 2 ? '(Basic / Mampu Menerapkan)' : ($lvl === 3 ? '(Intermediate / Membimbing Unit)' : ($lvl === 4 ? '(Advanced / Strategis Lintas Unit)' : '(Expert / Kebijakan Institusional)'))) }}
                                    </option>
                                @endfor
                            </select>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- 3. Kompetensi Sosial Kultural & Teknis --}}
            <div class="border-b border-gray-200 pb-5 space-y-4">
                <h2 class="text-sm font-black text-gray-900 uppercase tracking-wider">3. Kompetensi Sosial Kultural &amp; Teknis Bidang</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-3.5 rounded-xl bg-teal-50/50 border border-teal-200">
                        <label class="block text-xs font-bold text-teal-900 mb-1">SK.01 - Kompetensi Sosial Kultural (Perekat Bangsa)</label>
                        <select name="lvl_perekat_bangsa" class="w-full text-xs rounded-lg border-gray-300">
                            @for($lvl = 1; $lvl <= 5; $lvl++)
                                <option value="{{ $lvl }}" {{ (int) old('lvl_perekat_bangsa', $skj->lvl_perekat_bangsa) === $lvl ? 'selected' : '' }}>Level {{ $lvl }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="p-3.5 rounded-xl bg-blue-50/50 border border-blue-200">
                        <label class="block text-xs font-bold text-blue-900 mb-1">T.01 - Target Level Kompetensi Teknis Bidang</label>
                        <select name="lvl_teknis" class="w-full text-xs rounded-lg border-gray-300">
                            @for($lvl = 1; $lvl <= 5; $lvl++)
                                <option value="{{ $lvl }}" {{ (int) old('lvl_teknis', $skj->lvl_teknis) === $lvl ? 'selected' : '' }}>Level {{ $lvl }}</option>
                            @endfor
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Indikator &amp; Rincian Kompetensi Teknis Jabatan</label>
                    <textarea name="indikator_kompetensi_teknis" rows="3" class="w-full text-xs rounded-xl border-gray-300">{{ old('indikator_kompetensi_teknis', $skj->indikator_kompetensi_teknis) }}</textarea>
                </div>
            </div>

            {{-- 4. Syarat Kualifikasi Terstruktur (PNS & PPPK - UU 20/2023) --}}
            <div class="space-y-4">
                <h2 class="text-sm font-black text-gray-900 uppercase tracking-wider">4. Syarat Kualifikasi &amp; Kepangkatan Terstruktur (PNS &amp; PPPK)</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Minimal Pendidikan Formal</label>
                        <select name="min_pendidikan" class="w-full text-xs rounded-xl border-gray-300">
                            @foreach(['SMA/SMK', 'D-III', 'S-1/D-IV', 'Ners/Profesi', 'S-2/Magister', 'S-3/Doktor'] as $pend)
                                <option value="{{ $pend }}" {{ old('min_pendidikan', $skj->min_pendidikan) === $pend ? 'selected' : '' }}>{{ $pend }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Minimal Pangkat/Golongan PNS</label>
                        <select name="min_pangkat_pns" class="w-full text-xs rounded-xl border-gray-300">
                            @foreach(['II/a', 'II/b', 'II/c', 'II/d', 'III/a', 'III/b', 'III/c', 'III/d', 'IV/a', 'IV/b', 'IV/c', 'IV/d', 'IV/e'] as $gol)
                                <option value="{{ $gol }}" {{ old('min_pangkat_pns', $skj->min_pangkat_pns) === $gol ? 'selected' : '' }}>Golongan {{ $gol }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Minimal Golongan PPPK (Perpres 11/2024)</label>
                        <select name="min_golongan_pppk" class="w-full text-xs rounded-xl border-gray-300">
                            @foreach(['V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII', 'XIII', 'XIV', 'XV', 'XVI', 'XVII'] as $gPppk)
                                <option value="{{ $gPppk }}" {{ old('min_golongan_pppk', $skj->min_golongan_pppk) === $gPppk ? 'selected' : '' }}>Golongan {{ $gPppk }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Syarat Jabatan Fungsional Dosen (Khusus Dosen)</label>
                        <select name="min_jafung_dosen" class="w-full text-xs rounded-xl border-gray-300">
                            <option value="">-- Tidak Disyaratkan (Tendik / Umum) --</option>
                            @foreach(['Asisten Ahli', 'Lektor', 'Lektor Kepala', 'Guru Besar'] as $jf)
                                <option value="{{ $jf }}" {{ old('min_jafung_dosen', $skj->min_jafung_dosen) === $jf ? 'selected' : '' }}>Minimal {{ $jf }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Skor Minimal Assessment Center (0-100)</label>
                        <input type="number" step="0.5" min="0" max="100" name="min_skor_asesmen" value="{{ old('min_skor_asesmen', $skj->min_skor_asesmen) }}" class="w-full text-xs rounded-xl border-gray-300">
                    </div>
                    <div class="flex items-center pt-5">
                        <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-bold text-gray-800">
                            <input type="checkbox" name="wajib_diklat_kepemimpinan" value="1" {{ old('wajib_diklat_kepemimpinan', $skj->wajib_diklat_kepemimpinan) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                            <span>Wajib Lulus Diklat Kepemimpinan (PKP/PKA/PIM)</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-200">
                <a href="{{ route('anjab.skj.index') }}" class="px-5 py-2.5 text-xs font-bold text-gray-700 bg-gray-100 rounded-xl hover:bg-gray-200 transition">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 text-xs font-bold text-white bg-indigo-600 rounded-xl shadow hover:bg-indigo-700 transition">
                    💾 Simpan Standar Kompetensi Jabatan (SKJ)
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
