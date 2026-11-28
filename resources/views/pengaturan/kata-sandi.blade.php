{{-- Akun saya: pemilik mengganti kata sandinya sendiri. Perangkat lain keluar setelah diganti. --}}
<x-app-shell judul="Ganti kata sandi">
    <div class="s-pengaturan-form">
        <x-page-head judul="Ganti kata sandi" subjudul="Setelah diganti, akun Anda keluar dari perangkat lain. Perangkat ini tetap masuk."
            :kembali="['url' => route('pengaturan').'#akun-saya', 'label' => 'Pengaturan']" />

        <form method="POST" action="{{ route('pengaturan.kata-sandi.simpan') }}" novalidate>
            @csrf
            @method('PUT')
            {{-- Bantu pengelola kata sandi peramban mengenali akun. --}}
            <input type="text" name="nama_pengguna" value="{{ $pengguna->nama_pengguna }}" autocomplete="username" hidden readonly>
            <x-card besar class="s-pengaturan-form__kartu s-pengaturan-form__kartu--sempit">
                <x-field label="Kata sandi lama" name="kata_sandi_lama" sandi autocomplete="current-password" aria-required="true" />
                <x-field label="Kata sandi baru" name="kata_sandi_baru" sandi autocomplete="new-password" aria-required="true"
                    keterangan="Paling sedikit 8 karakter, tidak sama dengan nama pengguna atau nomor HP." />

                <div class="s-pengaturan-form__aksi">
                    <x-button varian="secondary" :href="route('pengaturan')">Batal</x-button>
                    <x-button type="submit" data-teks-memuat="Menyimpan…">Ganti kata sandi</x-button>
                </div>
            </x-card>
        </form>
    </div>
</x-app-shell>
