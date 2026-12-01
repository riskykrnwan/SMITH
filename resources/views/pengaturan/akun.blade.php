{{--
    Akun saya: pemilik mengubah nama, nama pengguna (bagian depan saja), dan nomor HP akunnya sendiri.
    Bagian toko di nama pengguna selalu dari server (AturanAkun).
--}}
<x-app-shell judul="Ubah akun">
    <div class="s-pengaturan-form">
        <x-page-head judul="Ubah akun" subjudul="Nama pengguna dan nomor HP dipakai untuk masuk."
            :kembali="['url' => route('pengaturan').'#akun-saya', 'label' => 'Pengaturan']" />

        <form method="POST" action="{{ route('pengaturan.akun.simpan') }}" novalidate>
            @csrf
            @method('PUT')
            <x-card besar class="s-pengaturan-form__kartu s-pengaturan-form__kartu--sempit">
                <x-field label="Nama" name="nama" :value="$pengguna->nama" maxlength="120" autocomplete="name" aria-required="true" />

                <x-field label="Nama pengguna" name="nama_pendek" :value="$pengguna->namaPendek()" :akhiran="'.'.$pengguna->toko->slug" maxlength="30"
                    autocapitalize="none" autocorrect="off" spellcheck="false" autocomplete="off" aria-required="true"
                    class="s-pengaturan-form__pendek"
                    keterangan="3 sampai 30 huruf kecil, angka, titik, atau strip. Bagian toko di belakangnya tetap." />

                <x-field label="Nomor HP" name="no_hp" tipe="tel" inputmode="tel" maxlength="20" autocomplete="tel"
                    :value="$pengguna->no_hp ? \App\Support\TampilanPesanan::nomor($pengguna->no_hp) : null"
                    :opsional="blank($pengguna->no_hp)" :aria-required="filled($pengguna->no_hp) ? 'true' : null"
                    keterangan="Dipakai untuk masuk dan memulihkan akun." />

                <x-field label="Kata sandi saat ini" name="kata_sandi_lama" sandi autocomplete="current-password"
                    keterangan="Wajib diisi kalau nama pengguna atau nomor HP berubah." />

                <div class="s-pengaturan-form__aksi">
                    <x-button varian="secondary" :href="route('pengaturan').'#akun-saya'">Batal</x-button>
                    <x-button type="submit">Simpan akun</x-button>
                </div>
            </x-card>
        </form>
    </div>
</x-app-shell>
