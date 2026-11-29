{{-- Langkah 4: Toko siap dipakai. Tombol di sini menandai panduan selesai (toko.panduan_selesai_pada). --}}
@php
    $ringkas = [
        ['Profil toko', $toko->nama, true],
        ['Data barang', $jumlahBarang > 0 ? $jumlahBarang.' barang' : 'Belum ada, bisa ditambah di Data barang', $jumlahBarang > 0],
        ['Akun pekerja', $jumlahPekerja > 0 ? $jumlahPekerja.' akun' : 'Belum ada, bisa ditambah di Pengaturan', $jumlahPekerja > 0],
    ];
@endphp

<ul class="s-panduan-ringkas">
    @foreach ($ringkas as [$judul, $nilai, $ada])
        <li @class(['s-panduan-ringkas__baris', 's-panduan-ringkas__baris--kosong' => ! $ada])>
            <span class="s-panduan-ringkas__tanda" aria-hidden="true"><i class="ph-bold {{ $ada ? 'ph-check' : 'ph-minus' }}"></i></span>
            <span class="s-panduan-ringkas__judul">{{ $judul }}</span>
            <span class="s-panduan-ringkas__nilai">{{ $nilai }}</span>
        </li>
    @endforeach
</ul>

<div class="s-panduan-selesai__aksi">
    <form method="POST" action="{{ route('panduan.selesai') }}">
        @csrf
        <input type="hidden" name="tujuan" value="beranda">
        <x-button type="submit" data-teks-memuat="Membuka…">Buka beranda toko</x-button>
    </form>
    <form method="POST" action="{{ route('panduan.selesai') }}">
        @csrf
        <input type="hidden" name="tujuan" value="jual">
        <x-button type="submit" varian="secondary" data-teks-memuat="Membuka…">Catat penjualan pertama</x-button>
    </form>
</div>
