{{--
    Dialog: lebar maks 380px, isi di tengah, di atas lapisan gelap. Perilaku dari modal Bootstrap:
    Esc menutup, fokus terkunci di dalam dialog, dan fokus kembali ke tombol pembuka saat ditutup.
    Buka dengan tombol ber-atribut data-bs-toggle="modal" data-bs-target="#id", atau langsung saat halaman
    dimuat dengan prop "buka" (mis. setelah penjualan disimpan).
    Contoh:
        <x-modal id="dialog-simpan" judul="Penjualan disimpan" centang>
            Rp46.000, 3 barang. Stok sudah dikurangi.
            <x-slot:aksi>
                <x-button varian="primary" penuh data-bs-dismiss="modal">Catat penjualan baru</x-button>
                <x-button varian="text" type="submit" form="form-batal">Batalkan penjualan ini</x-button>
            </x-slot:aksi>
        </x-modal>
    centang: animasi centang (aset/animasi-centang-simpan.svg) yang diputar ulang setiap dialog dibuka,
    dan langsung tampil di keadaan akhir bila pengguna meminta gerak dikurangi.
--}}
@props(['id', 'judul', 'centang' => false, 'buka' => false, 'aksi' => null])

<div {{ $attributes->class('modal fade s-dialog') }} id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}-judul"
    aria-hidden="true" @if ($buka) data-s-modal-buka @endif>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content s-dialog__isi">
            @if ($centang)
                <span class="s-dialog__centang" data-s-centang>{{ new Illuminate\Support\HtmlString(file_get_contents(public_path('aset/animasi-centang-simpan.svg'))) }}</span>
            @endif
            <h2 id="{{ $id }}-judul" class="s-dialog__judul">{{ $judul }}</h2>
            @if ($slot->isNotEmpty())
                <div class="s-dialog__teks">{{ $slot }}</div>
            @endif
            @if ($aksi && $aksi->isNotEmpty())
                <div class="s-dialog__aksi">{{ $aksi }}</div>
            @endif
        </div>
    </div>
</div>
