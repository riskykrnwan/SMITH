{{--
    Tambah dan Ubah pemasok (layar/pemasok.md: form tidak digambar; kolom Nama pemasok dan Nomor WhatsApp).
    Barang yang dipasok tidak diisi di sini: diturunkan dari kolom Pemasok di Data barang.
--}}
@php
    $ubah = $pemasok !== null;
    $judul = $ubah ? 'Ubah pemasok' : 'Tambah pemasok';
@endphp

<x-app-shell :judul="$judul">
    <div class="s-pemasok-form">
        <x-page-head :judul="$judul" subjudul="Nomor WhatsApp dipakai untuk tombol Kirim lewat WhatsApp di Pesan ke pemasok."
            :kembali="['url' => route('pemasok'), 'label' => 'Pemasok']" />

        <form method="POST" action="{{ $ubah ? route('pemasok.update', $pemasok) : route('pemasok.store') }}" novalidate>
            @csrf
            @if ($ubah) @method('PUT') @endif
            <x-card besar class="s-pemasok-form__kartu">
                <x-field label="Nama pemasok" name="nama" :value="$pemasok?->nama" maxlength="120" autocomplete="off"
                    aria-required="true" />

                <x-field label="Nomor WhatsApp" name="no_whatsapp" tipe="tel" inputmode="tel" opsional maxlength="20"
                    :value="\App\Support\PesanPemasok::tampilNomor($pemasok?->no_whatsapp)" autocomplete="off"
                    keterangan="Tanpa nomor, pesan ke pemasok ini belum bisa dikirim lewat WhatsApp." />

                <x-field label="Jadwal kirim" name="jadwal_kirim" :value="$pemasok?->jadwal_kirim" opsional maxlength="120" autocomplete="off"
                    keterangan="Hari atau jam pemasok biasa mengirim. Pemasok yang punya akun masuk juga bisa mengisinya." />

                @if ($ubah)
                    <div class="s-field">
                        <span class="s-field__label">Barang yang dipasok</span>
                        <p class="s-pemasok-form__barang">
                            {{ $teksBarang ?? 'Belum ada barang.' }}
                        </p>
                        <p class="s-field__ket">Diatur dari kolom Pemasok di <a href="{{ route('barang.index') }}">Data barang</a>.</p>
                    </div>
                @endif

                <div class="s-pemasok-form__aksi">
                    @if ($ubah)
                        <x-button varian="bahaya" ikon="trash" data-bs-toggle="modal" data-bs-target="#dialog-hapus-pemasok"
                            class="s-pemasok-form__hapus">Hapus pemasok</x-button>
                    @endif
                    <x-button varian="secondary" :href="route('pemasok')">Batal</x-button>
                    <x-button type="submit">Simpan pemasok</x-button>
                </div>
            </x-card>
        </form>

        @if ($ubah)
            <x-modal id="dialog-hapus-pemasok" judul="Hapus {{ $pemasok->nama }}?">
                Pemasok ini hilang dari daftar Pemasok, Barang masuk, dan Data barang.
                @if ($barang)
                    {{ count($barang) }} barang yang memakai pemasok ini menjadi tanpa pemasok tetap.
                @endif
                Nota barang masuk lama tetap tersimpan.
                <x-slot:aksi>
                    <form method="POST" action="{{ route('pemasok.destroy', $pemasok) }}" class="w-100">
                        @csrf
                        @method('DELETE')
                        <x-button type="submit" varian="bahaya" penuh data-teks-memuat="Menghapus…">Hapus pemasok</x-button>
                    </form>
                    <x-button varian="secondary" penuh data-bs-dismiss="modal">Batal</x-button>
                </x-slot:aksi>
            </x-modal>
        @endif
    </div>
</x-app-shell>
