<x-enterprise.forms.section
    id="section-pribadi"
    title="Data Pribadi"
    description="Informasi identitas utama, gelar, dan legalitas pegawai">

    <x-enterprise.forms.row cols="3">
        <x-enterprise.forms.field>
            <div class="w-full">
                <label for="nip" class="mb-2 block text-sm font-medium text-slate-700">
                    <span x-text="nipLabel">NIP (Nomor Induk Pegawai)</span>
                    <span class="font-bold text-red-500">*</span>
                </label>
                <input
                    type="text"
                    name="nip"
                    id="nip"
                    value="{{ old('nip', $pegawai->nip ?? '') }}"
                    @input="nipCode = $event.target.value"
                    x-bind:placeholder="nipPlaceholder"
                    {{ $canManage ? 'required' : 'readonly disabled' }}
                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 disabled:bg-slate-100 disabled:text-slate-500 {{ $errors->has('nip') ? 'border-red-500' : '' }}"
                >
                <p x-show="isNonAsn" class="mt-1 text-[11px] text-amber-700">
                    Gunakan kode unik instansi seperti <span class="font-mono font-semibold">PHL-FKP-001</span> atau <span class="font-mono font-semibold">ULP-FKP-001</span>.
                </p>
            </div>
        </x-enterprise.forms.field>

        <x-enterprise.forms.field>
            <x-enterprise.form-group label="NIK (Nomor Induk Kependudukan / KTP)">
                <x-enterprise.input name="nik" :value="old('nik', $pegawai->nik ?? '')" placeholder="Nomor KTP 16 digit..." maxlength="20" />
            </x-enterprise.form-group>
        </x-enterprise.forms.field>

        {{-- NIDN / NUPTK (Khusus Dosen PNS & Dosen PPPK) --}}
        <x-enterprise.forms.field>
            <div x-show="isDosen">
                <fieldset x-bind:disabled="!isDosen || {{ $canManage ? 'false' : 'true' }}" class="border-0 p-0 m-0 min-w-0 w-full">
                    <x-enterprise.form-group label="NIDN / NUPTK">
                        <x-enterprise.input name="nidn_nuptk"
                            :value="old('nidn_nuptk', $pegawai->nidn_nuptk ?? '')"
                            placeholder="Nomor Induk Dosen / NUPTK..." />
                    </x-enterprise.form-group>
                </fieldset>
            </div>
            <div x-show="!isDosen" class="text-xs text-slate-400 pt-7 italic">
                NIDN / NUPTK hanya berlaku untuk kategori Dosen.
            </div>
        </x-enterprise.forms.field>
    </x-enterprise.forms.row>

    {{-- Opsi Akun Login SIKAP untuk PHL / ULP (Hanya Admin/Pengelola saat belum punya akun) --}}
    @if($canManage)
        <div x-show="isNonAsn" class="my-4 p-3.5 rounded-xl border border-amber-200 bg-amber-50/70">
            @if(!($initHasExistingUser ?? false))
                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox"
                           name="create_user_account"
                           value="1"
                           x-model="createUserAccount"
                           class="mt-0.5 rounded border-amber-400 text-amber-600 focus:ring-amber-500">
                    <div class="text-xs">
                        <div class="font-bold text-amber-950">Buat Akun Login SIKAP untuk Pegawai PHL / ULP ini (Opsional)</div>
                        <p class="text-amber-800 mt-0.5 leading-relaxed">
                            Secara default pegawai Non-ASN (PHL/ULP) tidak dibuatkan akun login otomatis. Centang opsi ini bila pegawai membutuhkan akses login (Logbook/Presensi).
                            Email login unik otomatis: <span class="font-mono font-bold bg-white px-1.5 py-0.5 rounded border border-amber-200" x-text="previewEmailNonAsn"></span> (kata sandi awal: <span class="font-mono font-semibold">Password</span>).
                        </p>
                    </div>
                </label>
            @else
                <div class="flex items-center justify-between gap-2 text-xs text-emerald-900">
                    <div>
                        <span class="font-bold">✅ Pegawai Non-ASN ini sudah memiliki akun login aktif:</span>
                        <span class="font-mono font-semibold ml-1">{{ $pegawai->user->email }}</span>
                    </div>
                </div>
            @endif
        </div>
    @endif

    <x-enterprise.forms.row cols="3">
        <x-enterprise.forms.field>
            <x-enterprise.form-group label="Nama Lengkap (Tanpa Gelar)" required>
                <x-enterprise.input name="nama" :value="old('nama', $pegawai->nama ?? '')" required placeholder="Nama lengkap..." />
            </x-enterprise.form-group>
        </x-enterprise.forms.field>

        <x-enterprise.forms.field>
            <x-enterprise.form-group label="Gelar Depan">
                <x-enterprise.input name="gelar_depan" :value="old('gelar_depan', $pegawai->gelar_depan ?? '')" placeholder="Contoh: Dr., Prof., Ns." />
            </x-enterprise.form-group>
        </x-enterprise.forms.field>

        <x-enterprise.forms.field>
            <x-enterprise.form-group label="Gelar Belakang">
                <x-enterprise.input name="gelar_belakang" :value="old('gelar_belakang', $pegawai->gelar_belakang ?? '')" placeholder="Contoh: M.Kep., Sp.Kep.J., Ph.D." />
            </x-enterprise.form-group>
        </x-enterprise.forms.field>
    </x-enterprise.forms.row>

    <x-enterprise.forms.row cols="3">
        <x-enterprise.forms.field>
            <x-enterprise.form-group label="Tempat Lahir">
                <x-enterprise.input name="tempat_lahir" :value="old('tempat_lahir', $pegawai->tempat_lahir ?? '')" placeholder="Kota/Kabupaten lahir..." />
            </x-enterprise.form-group>
        </x-enterprise.forms.field>

        <x-enterprise.forms.field>
            <x-enterprise.form-group label="Tanggal Lahir">
                <x-enterprise.date-picker name="tanggal_lahir" :value="old('tanggal_lahir', isset($pegawai->tanggal_lahir) ? \Carbon\Carbon::parse($pegawai->tanggal_lahir)->format('Y-m-d') : '')" />
            </x-enterprise.form-group>
        </x-enterprise.forms.field>

        <x-enterprise.forms.field>
            <x-enterprise.form-group label="Jenis Kelamin">
                <x-enterprise.select name="jenis_kelamin">
                    <option value="">Pilih Jenis Kelamin</option>
                    <option value="L" @selected(old('jenis_kelamin', $pegawai->jenis_kelamin ?? '')=='L')>Laki-laki</option>
                    <option value="P" @selected(old('jenis_kelamin', $pegawai->jenis_kelamin ?? '')=='P')>Perempuan</option>
                </x-enterprise.select>
            </x-enterprise.form-group>
        </x-enterprise.forms.field>
    </x-enterprise.forms.row>

    <x-enterprise.forms.row cols="2">
        <x-enterprise.forms.field>
            <x-enterprise.form-group label="Agama">
                <x-enterprise.select name="agama">
                    <option value="">Pilih Agama</option>
                    @foreach(['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Khonghucu'] as $agama)
                        <option value="{{ $agama }}" @selected(old('agama', $pegawai->agama ?? '')==$agama)>
                            {{ $agama }}
                        </option>
                    @endforeach
                </x-enterprise.select>
            </x-enterprise.form-group>
        </x-enterprise.forms.field>

        {{-- Kartu Pegawai ASN (Khusus PNS: Dosen PNS & Tendik PNS) --}}
        <x-enterprise.forms.field>
            <div x-show="isPns">
                <fieldset x-bind:disabled="!isPns || {{ $canManage ? 'false' : 'true' }}" class="border-0 p-0 m-0 min-w-0 w-full">
                    <x-enterprise.form-group label="KARPEG / KARIS / KARSU (Khusus PNS)">
                        <x-enterprise.input name="karpeg_karis_karsu"
                            :value="old('karpeg_karis_karsu', $pegawai->karpeg_karis_karsu ?? '')"
                            placeholder="Nomor Kartu ASN / KARIS / KARSU" />
                    </x-enterprise.form-group>
                    <div class="mt-2">
                        <x-enterprise.form-group label="Upload Fotocopy KARPEG (PDF/Gambar)">
                            <x-enterprise.file-upload name="file_karpeg" accept=".pdf,.jpg,.jpeg,.png"/>
                            @if(isset($pegawai->file_karpeg) && $pegawai->file_karpeg && $pegawai->file_karpeg !== '-')
                                <p class="text-xs text-gray-500 mt-1">File saat ini: <a href="{{ route('document.preview', ['path' => $pegawai->file_karpeg]) }}" target="_blank" class="text-blue-600 underline font-semibold">Lihat Berkas KARPEG</a></p>
                            @endif
                        </x-enterprise.form-group>
                    </div>
                </fieldset>
            </div>
            <div x-show="!isPns" class="text-xs text-slate-400 pt-7 italic">
                <span x-show="isPppk">KARPEG / KARIS / KARSU hanya berlaku untuk pegawai berstatus PNS.</span>
                <span x-show="isNonAsn">Khusus Non-ASN (PHL / ULP) tidak menggunakan KARPEG.</span>
            </div>
        </x-enterprise.forms.field>
    </x-enterprise.forms.row>

    {{-- Legalitas Finansial & Jaminan Sosial (NPWP & BPJS) --}}
    <x-enterprise.forms.row cols="3">
        <x-enterprise.forms.field>
            <x-enterprise.form-group label="NPWP (Nomor Pokok Wajib Pajak)">
                <x-enterprise.input name="npwp" :value="old('npwp', $pegawai->npwp ?? '')" placeholder="Nomor NPWP..." />
            </x-enterprise.form-group>
        </x-enterprise.forms.field>

        <x-enterprise.forms.field>
            <x-enterprise.form-group label="No. BPJS Kesehatan">
                <x-enterprise.input name="bpjs_kesehatan" :value="old('bpjs_kesehatan', $pegawai->bpjs_kesehatan ?? '')" placeholder="Nomor BPJS Kesehatan..." />
            </x-enterprise.form-group>
        </x-enterprise.forms.field>

        <x-enterprise.forms.field>
            <x-enterprise.form-group label="No. BPJS Ketenagakerjaan">
                <x-enterprise.input name="bpjs_ketenagakerjaan" :value="old('bpjs_ketenagakerjaan', $pegawai->bpjs_ketenagakerjaan ?? '')" placeholder="Nomor BPJS Ketenagakerjaan..." />
            </x-enterprise.form-group>
        </x-enterprise.forms.field>
    </x-enterprise.forms.row>

</x-enterprise.forms.section>
