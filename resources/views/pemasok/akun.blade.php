{{--
    Akun masuk pemasok (docs/desain/layar/pemasok-masuk.md "Akun pemasok"). Khusus pemilik.
    Belum ada akun: buat nama pengguna dan kata sandi awal. Sudah ada: ubah nama pengguna, kata sandi, dan status.
--}}
@php
    $ada = $akun !== null;
    $judul = $ada ? 'Akun masuk '.$pemasok->nama : 'Buat akun masuk';
@endphp

<x-app-shell :judul="$judul">
    <div class="s-pengaturan-form">
        <x-page-head :judul="$judul"
            subjudul="Pemasok masuk untuk melihat sisa stok barangnya, riwayat kiriman, dan mengubah nomor WhatsApp serta jadwal kirimnya."
            :kembali="['url' => route('pemasok'), 'label' => 'Pemasok']" />

        <form method="POST" action="{{ $ada ? route('pemasok.akun.perbarui', $pemasok) : route('pemasok.akun.simpan', $pemasok) }}" novalidate>
            @csrf
            @if ($ada) @method('PUT') @endif
            <x-card besar class="s-pengaturan-form__kartu s-pengaturan-form__kartu--sempit">
                @unless ($ada)
                    <p class="s-pengaturan__teks">Untuk <b>{{ $pemasok->nama }}</b>. Pemasok hanya melihat barang yang Anda pilih dia sebagai pemasoknya, tanpa harga jual dan penjualan.</p>
                @endunless

                <x-field label="Nama pengguna" name="nama_pendek" :value="$akun?->namaPendek()" :akhiran="'.'.$slug" maxlength="30"
                    autocapitalize="none" spellcheck="false" autocomplete="off" aria-required="true" class="s-pengaturan-form__pendek"
                    keterangan="3 sampai 30 huruf kecil, angka, titik, atau strip. {{ $ada ? 'Bila diganti, nama lama tidak bisa dipakai untuk masuk lagi.' : 'Pemasok masuk dengan nama pengguna lengkap, mis. agen-sembako.'.$slug.'.' }}" />

                <x-field :label="$ada ? 'Kata sandi baru' : 'Kata sandi awal'" name="kata_sandi" sandi autocomplete="new-password"
                    :opsional="$ada ? '(boleh kosong)' : false"
                    :keterangan="$ada
                        ? 'Isi bila ingin mengganti. Setelah diganti, akun ini keluar dari semua perangkat.'
                        : 'Paling sedikit 8 karakter, tidak sama dengan nama pengguna. Berikan ke pemasok bersama nama penggunanya.'" />

                <div class="s-pengaturan-form__aksi">
                    <x-button varian="secondary" :href="route('pemasok')">Batal</x-button>
                    <x-button type="submit">{{ $ada ? 'Simpan akun' : 'Buat akun masuk' }}</x-button>
                </div>
            </x-card>
        </form>

        @if ($ada)
            <x-card class="s-pengaturan-form__kartu s-pengaturan-form__kartu--sempit s-pengaturan-status" aria-labelledby="judul-status-akun">
                <h2 id="judul-status-akun" class="s-kartu__judul">Status akun</h2>
                @if ($akun->status === 'aktif')
                    <p class="s-pengaturan__teks">Akun ini aktif. Akun yang dinonaktifkan langsung keluar dari semua perangkat dan tidak bisa masuk lagi.</p>
                    <div><x-button varian="bahaya" ikon="prohibit" data-bs-toggle="modal" data-bs-target="#dialog-nonaktifkan">Nonaktifkan akun</x-button></div>
                @else
                    <p class="s-pengaturan__teks">Akun ini nonaktif dan tidak bisa masuk.</p>
                    <form method="POST" action="{{ route('pemasok.akun.status', $pemasok) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="aktif" value="1">
                        <x-button type="submit" ikon="check-circle" data-teks-memuat="Mengaktifkan…">Aktifkan akun</x-button>
                    </form>
                @endif
            </x-card>

            @if ($akun->status === 'aktif')
                <x-modal id="dialog-nonaktifkan" judul="Nonaktifkan akun {{ $pemasok->nama }}?">
                    Akun ini langsung keluar dari semua perangkat dan tidak bisa masuk sampai diaktifkan lagi. Data pemasok tetap tersimpan.
                    <x-slot:aksi>
                        <form method="POST" action="{{ route('pemasok.akun.status', $pemasok) }}" class="w-100">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="aktif" value="0">
                            <x-button type="submit" varian="bahaya" penuh data-teks-memuat="Menonaktifkan…">Nonaktifkan akun</x-button>
                        </form>
                        <x-button varian="text" data-bs-dismiss="modal">Kembali</x-button>
                    </x-slot:aksi>
                </x-modal>
            @endif
        @endif
    </div>
</x-app-shell>
