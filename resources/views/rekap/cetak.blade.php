{{--
    Halaman cetak Rekap ("Unduh rekap", layar/rekap.md keputusan 3) untuk keempat periode. Lembar A4 yang rapi saat
    dicetak atau disimpan sebagai PDF lewat dialog cetak peramban. Bilah alat di atas lembar tidak ikut tercetak.
--}}
@php
    $adaPenjualan = collect($grafik['data'])->where('nilai', '>', 0);
@endphp

<x-layouts.dasar :judul="$judulCetak" class="s-badan-cetak">
    <div class="s-cetak">
        <div class="s-cetak__alat" data-s-tidak-dicetak>
            <a href="{{ $tautanRekap }}" class="s-kembali">
                <i class="ph-bold ph-caret-left" aria-hidden="true"></i>Rekap
            </a>
            <div class="s-cetak__alat-kanan">
                <p class="s-cetak__petunjuk">Pilih "Simpan sebagai PDF" untuk menyimpan berkas.</p>
                <x-button varian="dark" ikon="printer" data-s-cetak>Cetak atau simpan PDF</x-button>
            </div>
        </div>

        <main class="s-lembar" id="isi-utama">
            <header class="s-lembar__kepala">
                <div class="s-lembar__merek">
                    <img src="{{ asset('aset/logo-warungkita.svg') }}" alt="" width="36" height="36">
                    <span>WarungKita</span>
                </div>
                <div class="s-lembar__judul">
                    <h1>{{ $judulCetak }}</h1>
                    <p class="s-lembar__toko">{{ $namaToko }}</p>
                </div>
            </header>

            <section class="s-lembar__bagian" aria-labelledby="cetak-uang">
                <h2 id="cetak-uang">Ringkasan uang</h2>
                <table class="s-lembar__tabel">
                    <tbody>
                        @foreach ($stat as $s)
                            <tr>
                                <th scope="row">{{ $s['label'] }}</th>
                                <td class="s-lembar__catatan">{{ $s['badge'] ? $s['badge'].' '.$s['catatan'] : $s['catatan'] }}</td>
                                <td class="s-lembar__angka">{{ $s['nilai'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="s-lembar__keterangan">Selisih uang = penjualan dikurangi barang masuk pada periode ini, jadi bukan laba.</p>
            </section>

            <section class="s-lembar__bagian" aria-labelledby="cetak-bayar">
                <h2 id="cetak-bayar">Pembayaran</h2>
                <table class="s-lembar__tabel">
                    <tbody>
                        @foreach ($perMetode as $r)
                            <tr>
                                <th scope="row">{{ $r['label'] }}</th>
                                <td class="s-lembar__catatan">{{ $r['transaksi'] }} transaksi</td>
                                <td class="s-lembar__angka">{{ \App\Support\Rupiah::tampil($r['total']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>

            <section class="s-lembar__bagian" aria-labelledby="cetak-grafik">
                <h2 id="cetak-grafik">{{ $judulGrafik }}</h2>
                @if ($adaPenjualan->isEmpty())
                    <p class="s-lembar__kosong">Tidak ada penjualan tersimpan pada periode ini.</p>
                @else
                    <table class="s-lembar__tabel">
                        <thead>
                            <tr><th scope="col">{{ $kolomGrafik[0] }}</th><th scope="col" class="s-lembar__angka">Penjualan</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($adaPenjualan as $d)
                                <tr><td>{{ $d['judul'] }}</td><td class="s-lembar__angka">{{ $d['teks'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                    <p class="s-lembar__keterangan">{{ $kolomGrafik[0] }} tanpa penjualan tidak ditulis.</p>
                @endif
            </section>

            <section class="s-lembar__bagian" aria-labelledby="cetak-laku">
                <h2 id="cetak-laku">Paling laris</h2>
                @if ($laku->isEmpty())
                    <p class="s-lembar__kosong">Tidak ada penjualan tersimpan pada periode ini.</p>
                @else
                    <table class="s-lembar__tabel">
                        <thead>
                            <tr><th scope="col">Barang</th><th scope="col">Jumlah</th><th scope="col">Transaksi</th><th scope="col" class="s-lembar__angka">Penjualan</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($laku as $r)
                                <tr><td>{{ $r['nama'] }}</td><td>{{ $r['jumlah'] }}</td><td>{{ $r['transaksi'] }} transaksi</td><td class="s-lembar__angka">{{ $r['nilai'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>

            <section class="s-lembar__bagian" aria-labelledby="cetak-pesanan">
                <h2 id="cetak-pesanan">Pesanan online</h2>
                <table class="s-lembar__tabel">
                    <tbody>
                        <tr><th scope="row">Selesai</th><td class="s-lembar__angka">{{ $pesanan['selesai'] }} pesanan</td></tr>
                        <tr><th scope="row">Dibatalkan</th><td class="s-lembar__angka">{{ $pesanan['dibatalkan'] }} pesanan</td></tr>
                    </tbody>
                </table>
            </section>

            @if ($perlu !== null)
                <section class="s-lembar__bagian" aria-labelledby="cetak-perlu">
                    <h2 id="cetak-perlu">Perlu dipesan</h2>
                    @if ($perlu->isEmpty())
                        <p class="s-lembar__kosong">Semua stok aman. Belum ada barang di bawah batas pesan.</p>
                    @else
                        <table class="s-lembar__tabel">
                            <thead>
                                <tr><th scope="col">Barang</th><th scope="col">Sisa</th><th scope="col" class="s-lembar__angka">Batas pesan</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($perlu as $b)
                                    <tr>
                                        <td>{{ $b['nama'] }}</td>
                                        <td><x-badge :varian="$b['habis'] ? 'bad' : 'warn'" :titik="false">{{ $b['sisa'] }}</x-badge></td>
                                        <td class="s-lembar__angka">{{ $b['batas'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                    @unless ($hariIni)
                        <p class="s-lembar__keterangan">{{ \App\Http\Controllers\RekapController::CATATAN_STOK_KINI }}</p>
                    @endunless
                </section>
            @endif

            <footer class="s-lembar__kaki">
                <p>Hanya penjualan tersimpan yang dihitung. Penjualan yang dibatalkan tidak ikut. Laba tidak dihitung karena harga beli tidak tercatat per penjualan.</p>
                <p>Dicetak {{ $dicetak }} oleh {{ $pencetak }}.</p>
            </footer>
        </main>
    </div>
</x-layouts.dasar>
