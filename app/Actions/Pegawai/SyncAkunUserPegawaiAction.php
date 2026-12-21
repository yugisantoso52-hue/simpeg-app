<?php

namespace App\Actions\Pegawai;

use App\Models\Pegawai;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class SyncAkunUserPegawaiAction
{
    /**
     * Hasilkan email login default unik sesuai NIP / Kode Pegawai:
     * - ASN (PNS/PPPK): {nip_digits}@staff.unri.ac.id
     * - Non-ASN (PHL/ULP): kode penuh tanpa pemisah, misal phlfkp001@staff.unri.ac.id / ulpfkp001@staff.unri.ac.id
     */
    public static function generateDefaultEmail(Pegawai $pegawai): string
    {
        $rawNip = trim((string) ($pegawai->nip ?? ''));

        if ($pegawai->isNonAsn() || preg_match('/[A-Za-z]/', $rawNip)) {
            $slug = strtolower((string) preg_replace('/[^A-Za-z0-9]/', '', $rawNip));
            $identifier = $slug !== '' ? $slug : 'pegawai_' . $pegawai->id;
            return $identifier . '@staff.unri.ac.id';
        }

        $nipClean = preg_replace('/[^0-9]/', '', $rawNip);
        $identifier = !empty($nipClean) ? $nipClean : 'pegawai_' . $pegawai->id;

        return $identifier . '@staff.unri.ac.id';
    }

    /**
     * Sinkronisasikan akun login user ke data pegawai
     */
    public function execute(Pegawai $pegawai, ?string $oldNip = null, bool $isCreate = false, array $data = []): void
    {
        if ($isCreate) {
            $this->createUserAccount($pegawai, $data);
        } else {
            $this->updateUserAccount($pegawai, $oldNip, $data);
        }
    }

    /**
     * Buat akun login baru untuk pegawai.
     * Bagi pegawai Non-ASN (PHL/ULP), akun hanya dibuat apabila $data['create_user_account'] aktif.
     */
    protected function createUserAccount(Pegawai $pegawai, array $data = []): void
    {
        if ($pegawai->isNonAsn() && empty($data['create_user_account'])) {
            return;
        }

        if (User::where('pegawai_id', $pegawai->id)->exists()) {
            return;
        }

        $rolePegawai = Role::where('name', 'pegawai')->first();
        if (!$rolePegawai) {
            return;
        }

        $emailLogin = self::generateDefaultEmail($pegawai);

        // Pastikan tidak menabrak email yang sudah terdaftar
        if (User::where('email', $emailLogin)->exists()) {
            $parts = explode('@', $emailLogin, 2);
            $emailLogin = ($parts[0] ?? 'pegawai') . '_' . $pegawai->id . '@' . ($parts[1] ?? 'staff.unri.ac.id');
        }

        User::create([
            'name'                 => $pegawai->nama,
            'email'                => $emailLogin,
            'password'             => Hash::make('Password'),
            'role_id'              => $rolePegawai->id,
            'pegawai_id'           => $pegawai->id,
            'must_change_password' => true,
        ]);
    }

    /**
     * Perbarui akun login user jika NIP, email, atau nama berubah;
     * serta dukung pembuatan akun opsional bagi PHL/ULP saat admin mencentang opsi di halaman Edit.
     */
    protected function updateUserAccount(Pegawai $pegawai, ?string $oldNip = null, array $data = []): void
    {
        $user = User::where('pegawai_id', $pegawai->id)->first();

        if (!$user) {
            if (!$pegawai->isNonAsn() || !empty($data['create_user_account'])) {
                $this->createUserAccount($pegawai, $data);
            }
            return;
        }

        $newEmail = $user->email;

        if ($oldNip !== null && $oldNip !== $pegawai->nip) {
            $candidateNipEmail = self::generateDefaultEmail($pegawai);
            if (!User::where('email', $candidateNipEmail)->where('id', '!=', $user->id)->exists()) {
                $newEmail = $candidateNipEmail;
            }
        }

        if (!empty($pegawai->email)) {
            $candidatePegawaiEmail = trim((string) $pegawai->email);
            if (!User::where('email', $candidatePegawaiEmail)->where('id', '!=', $user->id)->exists()) {
                $newEmail = $candidatePegawaiEmail;
            }
        }

        $user->update([
            'name'  => $pegawai->nama,
            'email' => $newEmail,
        ]);
    }
}
