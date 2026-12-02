{{--
    Profil pemasok (docs/desain/layar/pemasok-masuk.md). Pemasok mengubah nomor WhatsApp dan jadwal kirim.
    Nama pemasok hanya dibaca: diubah pemilik di halaman Pemasok.
--}}
<x-app-shell judul="Profil pemasok">
    <div class="s-pengaturan-form">
        <x-page-head judul="Profil pemasok" :subjudul="'Dilihat pemilik '.$toko->nama.' di halaman Pemasok.'" />

        @if ($kabar)
            <x-toast>{{ $kabar }}</x-toast>
        @endif

        <form method="POST" action="{{ route('pemasok-saya.profil.simpan') }}" novalidate>
            @csrf
            @method('PUT')
            <x-card besar class="s-pengaturan-form__kartu s-pengaturan-form__kartu--sempit">
                <div class="s-field">
                    <span class="s-field__label">Nama pemasok</span>
                    <p class="s-profil-pemasok__nama">{{ $pemasok->nama }}</p>
                    <p class="s-field__ket">Nama hanya bisa diubah pemilik toko.</p>
                </div>

                <x-field label="Nomor WhatsApp" name="no_whatsapp" tipe="tel" inputmode="tel" opsional maxlength="20" autocomplete="tel"
                    :value="\App\Support\PesanPemasok::tampilNomor($pemasok->no_whatsapp)"
                    keterangan="Dipakai toko untuk mengirim pesanan barang kepada Anda." />

                <x-field label="Jadwal kirim" name="jadwal_kirim" opsional maxlength="120" autocomplete="off" :value="$pemasok->jadwal_kirim"
                    keterangan="Tulis bebas, mis. Senin dan Kamis pagi." />

                <div class="s-pengaturan-form__aksi">
                    <x-button type="submit">Simpan profil</x-button>
                </div>
            </x-card>
        </form>
    </div>
</x-app-shell>
