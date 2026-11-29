{{-- Data barang (docs/desain/layar/data-barang.md). Khusus pemilik. "Impor dari Excel" belum dibangun. --}}
@php
    $kolom = [
        'Barang',
        'Dibeli per',
        ['label' => 'Harga jual', 'kanan' => true],
        ['label' => 'Batas pesan', 'kanan' => true],
        ['label' => 'Aksi', 'tersembunyi' => true],
    ];
@endphp

<x-app-shell judul="Data barang">
    <div class="s-barang-data" data-s-barang>
        <x-page-head judul="Data barang" subjudul="Satuan, harga jual, dan batas pesan ulang setiap barang." />

        @if ($kabar)
            <x-note ikon="check-circle" role="status" class="s-barang-data__kabar">{{ $kabar }}</x-note>
        @endif

        <section class="s-kartu s-barang-data__kartu" aria-label="Daftar barang">
            <div class="s-barang-data__alat">
                <form method="GET" action="{{ route('barang.index') }}" class="s-barang-data__cari" role="search">
                    <label for="cari-barang" class="visually-hidden">Cari barang</label>
                    <i class="ph-bold ph-magnifying-glass" aria-hidden="true"></i>
                    <input id="cari-barang" type="search" name="cari" value="{{ $cari }}" placeholder="Cari barang"
                        autocomplete="off" class="s-barang-data__cari-isian" data-s-barang-cari>
                </form>
                <x-button varian="primary" ikon="plus" gaya-ikon="bold" :href="route('barang.create')" class="s-barang-data__tambah">
                    Tambah barang
                </x-button>
            </div>

            @if (! $adaBarang)
                <div class="s-barang-data__kosong">
                    <p class="s-barang-data__kosong-judul">Belum ada barang</p>
                    <p>Tambahkan barang pertama Anda. Satuan, harga jual, dan batas pesan diisi sekali di sini.</p>
                </div>
            @else
                <p class="s-barang-data__kosong" data-s-barang-tidak-cocok @if ($barang->isNotEmpty()) hidden @endif>
                    Tidak ada barang yang cocok dengan "<span data-s-barang-kata>{{ $cari }}</span>".
                </p>

                <x-tabel judul="Data barang" :kolom="$kolom" class="s-barang-data__tabel">
                    @foreach ($barang as $b)
                        <tr data-s-barang-baris data-cari="{{ $b['cari'] }}">
                            <td>
                                <span class="s-barang">
                                    <span class="s-ubin-barang s-ubin-barang--kecil">
                                        @if ($b['gambar'])
                                            <img src="{{ $b['gambar'] }}" alt="{{ $b['nama'] }}" width="28" height="28" loading="lazy" decoding="async">
                                        @else
                                            <i class="ph-duotone ph-package" aria-hidden="true"></i>
                                        @endif
                                    </span>
                                    <span class="s-barang__teks">
                                        <span class="s-barang__nama">{{ $b['nama'] }}</span>
                                        @if ($b['kategori'])<span class="s-barang__detail">{{ $b['kategori'] }}</span>@endif
                                    </span>
                                </span>
                            </td>
                            <td>{{ $b['dibeli'] }}</td>
                            <td class="s-tabel__angka s-barang-data__harga">{{ $b['harga'] }}</td>
                            <td class="s-tabel__angka">{{ $b['batas'] }}</td>
                            <td class="s-tabel__aksi">
                                <x-button varian="text" :href="route('barang.edit', $b['barang'])" aria-label="Ubah {{ $b['nama'] }}">Ubah</x-button>
                            </td>
                        </tr>
                    @endforeach

                    <x-slot:hp>
                        @foreach ($barang as $b)
                            <x-tabel.baris-hp :gambar="$b['gambar']" :nama="$b['nama']" :detail="'Dibeli per '.$b['dibeli']"
                                :nilai="$b['harga']" :href="route('barang.edit', $b['barang'])"
                                data-s-barang-baris data-cari="{{ $b['cari'] }}" />
                        @endforeach
                    </x-slot:hp>
                </x-tabel>
            @endif
        </section>
    </div>
</x-app-shell>
