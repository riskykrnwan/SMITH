{{-- Ubah profil toko (pengaturan.md "Ubah" pada Profil toko). Slug (alamat halaman toko) tidak bisa diubah. --}}
<x-app-shell judul="Ubah profil toko">
    <div class="s-pengaturan-form">
        <x-page-head judul="Ubah profil toko" subjudul="Nama, lokasi, dan jam buka tampil di halaman toko untuk pelanggan."
            :kembali="['url' => route('pengaturan'), 'label' => 'Pengaturan']" />

        <form method="POST" action="{{ route('pengaturan.profil.simpan') }}" novalidate>
            @csrf
            @method('PUT')
            <x-card besar class="s-pengaturan-form__kartu">
                <x-field label="Nama toko" name="nama" :value="$nilai['nama']" maxlength="120" autocomplete="organization" aria-required="true" />
                <x-field label="Lokasi" name="lokasi" :value="$nilai['lokasi']" opsional maxlength="255" autocomplete="street-address"
                    placeholder="contoh: Pasar Sentral, Blok B no. 12" />
                <div class="s-pengaturan-form__dua">
                    <x-field label="Jam buka" name="jam_buka" tipe="time" :value="$nilai['jam_buka']" aria-required="true" />
                    <x-field label="Jam tutup" name="jam_tutup" tipe="time" :value="$nilai['jam_tutup']" aria-required="true" />
                </div>
                <p class="s-field__ket s-pengaturan-form__ket-jam">Dipakai untuk tanda Buka atau Tutup di halaman toko. Pesanan tetap bisa dikirim saat toko tutup.</p>
                <x-field label="Nomor WhatsApp toko" name="no_whatsapp" tipe="tel" inputmode="tel" :value="$nilai['no_whatsapp']" opsional
                    maxlength="20" autocomplete="tel" placeholder="08xx xxxx xxxx"
                    keterangan="Dipakai tombol Hubungi toko di halaman pelanggan. Kosongkan bila tidak ingin menampilkan nomor." />

                <x-note ikon="link" netral>
                    Alamat halaman toko <b class="s-pengaturan__alamat">{{ \App\Support\TampilanPesanan::alamatToko($toko) }}</b> tidak bisa diubah
                    supaya tautan yang sudah dibagikan tetap berlaku.
                </x-note>

                <div class="s-pengaturan-form__aksi">
                    <x-button varian="secondary" :href="route('pengaturan')">Batal</x-button>
                    <x-button type="submit">Simpan profil</x-button>
                </div>
            </x-card>
        </form>
    </div>
</x-app-shell>
