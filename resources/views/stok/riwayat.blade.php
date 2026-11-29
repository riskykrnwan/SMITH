{{-- Riwayat satu barang (docs/desain/layar/riwayat.md). Pemilik dan pekerja; tidak ada angka rupiah. --}}
@php
    $judul = 'Riwayat '.Str::lower($barang->nama);
    $kolom = [
        'Waktu',
        'Kejadian',
        'Oleh',
        ['label' => 'Perubahan', 'kanan' => true],
        ['label' => 'Sisa', 'kanan' => true],
    ];
@endphp

<x-app-shell :judul="$judul">
    <div class="s-riwayat">
        <x-page-head :judul="$judul" subjudul="Semua kejadian yang mengubah stok barang ini."
            :kembali="['url' => route('stok.index'), 'label' => 'Sisa stok']" />

        <section class="s-kartu s-riwayat__ringkas" aria-label="Ringkasan {{ Str::lower($barang->nama) }}">
            <div class="s-riwayat__barang">
                <span class="s-ubin-barang s-riwayat__ubin">
                    @if ($gambar)
                        <img src="{{ $gambar }}" alt="{{ $barang->nama }}" width="42" height="42">
                    @else
                        <i class="ph-duotone ph-package" aria-hidden="true"></i>
                    @endif
                </span>
                <span class="s-riwayat__nama">
                    <strong>{{ $barang->nama }}</strong>
                    @if ($asal)<span>{{ $asal }}</span>@endif
                </span>
            </div>
            <p class="s-riwayat__angka">
                <span>Sisa sekarang</span>
                <strong>{{ $sisa }} <small>{{ $setara }}</small></strong>
            </p>
            <p class="s-riwayat__angka">
                <span>Batas pesan</span>
                <strong>{{ $batas }}</strong>
            </p>
            <span class="s-stok__status">
                <x-badge :varian="$status->varianBadge()">{{ $status->label() }}</x-badge>
                @if ($perluDicek)
                    <span class="s-stok__cek"><i class="ph-duotone ph-warning" aria-hidden="true"></i>Perlu dicek</span>
                @endif
            </span>
        </section>

        <section class="s-kartu s-riwayat__daftar" aria-labelledby="judul-keluar-masuk">
            <h2 id="judul-keluar-masuk" class="s-riwayat__judul">Keluar dan masuk</h2>

            @if ($baris === [])
                <p class="teks-sekunder mb-0">Belum ada kejadian untuk barang ini. Stok berubah saat barang masuk, terjual, atau disesuaikan.</p>
            @else
                <x-tabel :judul="'Keluar dan masuk '.Str::lower($barang->nama)" :kolom="$kolom" class="s-riwayat__tabel">
                    @foreach ($baris as $b)
                        <tr>
                            <td class="s-tabel__redup s-riwayat__waktu">{{ $b['waktu'] }}</td>
                            <td class="s-riwayat__kejadian">{{ $b['kejadian'] }}</td>
                            <td>{{ $b['oleh'] }}</td>
                            <td class="s-tabel__angka"><x-badge :varian="$b['naik'] ? 'ok' : 'netral'" :titik="false">{{ $b['perubahan'] }}</x-badge></td>
                            <td class="s-tabel__angka s-riwayat__sisa">{{ $b['sisa'] }}</td>
                        </tr>
                    @endforeach

                    <x-slot:hp>
                        @foreach ($baris as $b)
                            <x-tabel.baris-hp :nama="$b['kejadian']" :detail="$b['waktu'].', '.$b['oleh']" class="s-riwayat__baris">
                                <x-badge :varian="$b['naik'] ? 'ok' : 'netral'" :titik="false">{{ $b['perubahan'] }}</x-badge>
                                <span class="s-riwayat__sisa-hp">sisa {{ $b['sisa'] }}</span>
                            </x-tabel.baris-hp>
                        @endforeach
                    </x-slot:hp>
                </x-tabel>
            @endif

            @if ($berikutnya || $halamanLanjut)
                <div class="s-riwayat__halaman">
                    @if ($halamanLanjut)
                        <x-button varian="text" :href="route('stok.riwayat', $barang)">Kejadian terbaru</x-button>
                    @endif
                    @if ($berikutnya)
                        <x-button varian="text" :href="$berikutnya">Kejadian lebih lama</x-button>
                    @endif
                </div>
            @endif
        </section>
    </div>
</x-app-shell>
