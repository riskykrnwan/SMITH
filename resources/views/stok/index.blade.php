{{-- Sisa stok (docs/desain/layar/stok.md). Pemilik dan pekerja; pekerja tanpa tombol "Buat pesan ke pemasok". --}}
@php
    $pemilik = auth()->user()->adalahPemilik();
    $tautan = [
        'semua' => route('stok.index'),
        'pesan' => route('stok.index', ['saring' => 'pesan']),
    ];
    $kolom = [
        'Barang',
        ['label' => 'Sisa', 'kanan' => true],
        ['label' => 'Setara', 'kanan' => true],
        ['label' => 'Batas pesan', 'kanan' => true],
        'Status',
        ['label' => 'Aksi', 'tersembunyi' => true],
    ];
    $tampil = fn (array $b) => $saring === 'semua' || $b['perlu_dipesan'];
@endphp

<x-app-shell judul="Sisa stok">
    <div class="s-stok" data-s-stok data-saring="{{ $saring }}">
        <x-page-head judul="Sisa stok" subjudul="Dihitung otomatis dari penjualan, barang masuk, dan penyesuaian.">
            @if ($pemilik)
                <x-slot:aksi>
                    <x-button varian="dark" ikon="chat-circle-text" :href="route('pesan-pemasok')">Buat pesan ke pemasok</x-button>
                </x-slot:aksi>
            @endif
        </x-page-head>

        <x-stock-condition :aman="$kondisi['aman']" :menipis="$kondisi['menipis']" :habis="$kondisi['habis']"
            :perlu-dipesan="$perluDipesan" :href-pesan="$tautan['pesan']" />

        <section class="s-kartu s-stok__daftar" aria-labelledby="judul-semua-barang">
            <div class="s-stok__kepala">
                <h2 id="judul-semua-barang" class="s-stok__judul">Semua barang</h2>
                <x-segmented label="Saring barang" :pilihan="['semua' => 'Semua '.$jumlahSemua, 'pesan' => 'Perlu dipesan '.$jumlahPesan]"
                    :tautan="$tautan" :nilai="$saring" data-s-stok-segmen />
            </div>

            @if ($jumlahSemua === 0)
                <div class="s-stok__kosong">
                    <p class="s-stok__kosong-judul">Belum ada barang</p>
                    <p class="teks-sekunder mb-0">
                        {{ $pemilik ? 'Tambahkan barang di Data barang. Sisa stok dihitung setelah barang masuk dicatat.' : 'Minta pemilik toko menambahkan barang di Data barang.' }}
                    </p>
                </div>
            @else
                <x-tabel judul="Sisa stok" :kolom="$kolom">
                    @foreach ($baris as $b)
                        <tr data-perlu-pesan="{{ $b['perlu_dipesan'] ? '1' : '0' }}" @unless ($tampil($b)) hidden @endunless>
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
                            <td class="s-tabel__angka s-tabel__tebal">{{ $b['sisa'] }}</td>
                            <td @class(['s-tabel__angka', 's-tabel__redup' => ! $b['perlu_dicek'], 's-stok__minus' => $b['perlu_dicek']])>{{ $b['setara'] }}</td>
                            <td class="s-tabel__angka">{{ $b['batas'] }}</td>
                            <td>
                                <span class="s-stok__status">
                                    <x-badge :varian="$b['varian']">{{ $b['status_label'] }}</x-badge>
                                    @if ($b['perlu_dicek'])
                                        <span class="s-stok__cek"><i class="ph-duotone ph-warning" aria-hidden="true"></i>Perlu dicek</span>
                                    @endif
                                </span>
                            </td>
                            <td class="s-tabel__aksi">
                                <x-button varian="text" :href="route('stok.riwayat', $b['barang'])" aria-label="Riwayat {{ Str::lower($b['nama']) }}">Riwayat</x-button>
                            </td>
                        </tr>
                    @endforeach

                    <x-slot:hp>
                        @foreach ($baris as $b)
                            <x-tabel.baris-hp :gambar="$b['gambar']" :nama="$b['nama']" :detail="$b['setara'].', batas '.$b['batas']"
                                :nilai="$b['sisa']" :href="route('stok.riwayat', $b['barang'])"
                                data-perlu-pesan="{{ $b['perlu_dipesan'] ? '1' : '0' }}" :hidden="! $tampil($b)">
                                <x-badge :varian="$b['varian']" :titik="false">{{ $b['status_label'] }}</x-badge>
                                @if ($b['perlu_dicek'])
                                    <span class="s-stok__cek"><i class="ph-duotone ph-warning" aria-hidden="true"></i>Perlu dicek</span>
                                @endif
                            </x-tabel.baris-hp>
                        @endforeach
                    </x-slot:hp>
                </x-tabel>

                <p class="s-stok__kosong teks-sekunder" role="status" data-s-stok-kosong @if ($saring === 'semua' || $jumlahPesan > 0) hidden @endif>
                    Tidak ada barang yang perlu dipesan. Semua sisa masih di atas batas pesan.
                </p>
            @endif
        </section>
    </div>
</x-app-shell>
