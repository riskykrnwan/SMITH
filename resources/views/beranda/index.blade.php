{{-- Beranda dasbor (docs/desain/layar/beranda.md, screenshot/baru/BerandaDasbor*). Khusus pemilik. --}}
@php
    $kolomAnalisis = [
        'Barang',
        ['label' => 'Terjual', 'kanan' => true],
        ['label' => 'Rata-rata per hari', 'kanan' => true],
        ['label' => 'Sisa', 'kanan' => true],
        ['label' => 'Cukup untuk', 'kanan' => true],
        'Saran',
    ];
    $kolomTerakhir = ['Waktu', 'Barang', 'Dicatat oleh', 'Sumber', ['label' => 'Total', 'kanan' => true], 'Status'];
@endphp

<x-app-shell judul="Beranda">
    <div class="s-beranda">
        <x-page-head :judul="$sapaan" subjudul="Ringkasan {{ $namaToko }} hari ini.">
            <x-slot:aksi>
                <p class="s-tombol-tanggal"><i class="ph-duotone ph-calendar-blank" aria-hidden="true"></i>{{ $tanggal }}</p>
                <x-button varian="dark" ikon="download-simple" :href="route('rekap.cetak')">Unduh rekap</x-button>
            </x-slot:aksi>
        </x-page-head>

        <div class="s-beranda__isi">
            {{-- Kartu statistik --}}
            <div class="s-stat-grup">
                <x-stat ikon="money" label="Penjualan hari ini" :nilai="$stat['penjualan']['nilai']" :badge="$stat['penjualan']['badge']"
                    :varian-badge="$stat['penjualan']['varian']" :catatan="$stat['penjualan']['catatan']" />
                <x-stat ikon="tray-arrow-down" label="Barang masuk" :nilai="$stat['masuk']['nilai']" :badge="$stat['masuk']['badge']"
                    :varian-badge="$stat['masuk']['varian']" :catatan="$stat['masuk']['catatan']" :catatan-di-hp="false" />
                <x-stat ikon="package" label="Perlu dipesan" :nilai="$stat['perlu']['nilai']" :badge="$stat['perlu']['badge']"
                    :varian-badge="$stat['perlu']['varian']" :catatan="$stat['perlu']['catatan']" :catatan-di-hp="false" />
            </div>

            <x-rincian-bayar :rincian="$perMetode" judul="Pembayaran hari ini" />

            {{-- Grafik 7 hari + Stok menipis --}}
            <div class="s-beranda__baris">
                <x-card judul="Penjualan 7 hari terakhir" ikon="chart-bar" class="s-beranda__lebar s-beranda__grafik">
                    <x-slot:aksi><span class="s-beranda__pil">7 hari</span></x-slot:aksi>
                    <x-bar-chart :data="$grafik" judul="Penjualan per hari, 7 hari terakhir" :kolom="['Hari', 'Penjualan']" />
                </x-card>

                <x-card judul="Stok menipis" ikon="package" class="s-beranda__sempit s-beranda__menipis">
                    <x-slot:aksi>
                        <x-button varian="text" :href="route('stok.index', ['saring' => 'pesan'])">Lihat semua</x-button>
                    </x-slot:aksi>
                    @forelse ($menipis as $b)
                        <x-stock-bar :nama="$b['nama']" :gambar="$b['gambar']" :sisa="$b['sisa']" :persen="$b['persen']"
                            :habis="$b['habis']" :keterangan="$b['batas']" />
                    @empty
                        <div class="s-kartu__kosong">
                            <p class="s-kartu__kosong-judul">Semua stok aman</p>
                            <p>Belum ada barang di bawah batas pesan.</p>
                        </div>
                    @endforelse
                    @if ($jumlahPerluDipesan > 0)
                        <x-button varian="secondary" ikon="chat-circle-text" penuh :href="route('pesan-pemasok')" class="s-beranda__menipis-aksi">
                            Buat pesan ke pemasok
                        </x-button>
                    @endif
                </x-card>
            </div>

            {{-- Paling sering dibeli + Pesanan online --}}
            <div class="s-beranda__baris">
                <x-card judul="Paling sering dibeli, 7 hari" ikon="trend-up" class="s-beranda__lebar s-beranda__laku">
                    <x-slot:aksi><span class="s-beranda__pil">Transaksi</span></x-slot:aksi>
                    @if ($laku->isEmpty())
                        <div class="s-kartu__kosong">
                            <p class="s-kartu__kosong-judul">Belum ada penjualan</p>
                            <p>Barang yang paling sering dibeli 7 hari terakhir tampil di sini.</p>
                        </div>
                    @else
                        <ol class="s-laku">
                            @foreach ($laku as $i => $r)
                                <li @class(['s-laku__baris', 's-laku__baris--utama' => $i === 0])>
                                    <span class="s-ubin-barang s-laku__ubin">
                                        @if ($r['gambar'])
                                            <img src="{{ $r['gambar'] }}" alt="{{ $r['nama'] }}" width="22" height="22" loading="lazy" decoding="async">
                                        @else
                                            <i class="ph-duotone ph-package" aria-hidden="true"></i>
                                        @endif
                                    </span>
                                    <span class="s-laku__teks">
                                        <span class="s-laku__atas">
                                            <span class="s-laku__nama">{{ $r['nama'] }}</span>
                                            <span class="s-laku__nilai"><strong>{{ $r['transaksi'] }}</strong> transaksi</span>
                                        </span>
                                        <span class="s-laku__bilah" aria-hidden="true"><span style="width: {{ $r['persen'] }}%"></span></span>
                                    </span>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                    <p class="s-kartu__catatan">Jumlah transaksi yang memuat barang itu, {{ $rentang }}.</p>
                </x-card>

                <x-card judul="Pesanan online" ikon="shopping-bag" class="s-beranda__sempit s-beranda__online">
                    <x-slot:aksi><x-button varian="text" :href="route('pesanan.index')">Buka</x-button></x-slot:aksi>
                    <dl class="s-online">
                        <div class="s-online__kotak s-online__kotak--baru"><dt>Baru</dt><dd>{{ $pesanan['baru'] }}</dd></div>
                        <div class="s-online__kotak"><dt>Diproses</dt><dd>{{ $pesanan['diproses'] }}</dd></div>
                        <div class="s-online__kotak"><dt>Siap</dt><dd>{{ $pesanan['siap'] }}</dd></div>
                    </dl>
                    <dl class="s-online__ringkas">
                        <div><dt>Penjualan online, 7 hari</dt><dd>{{ \App\Support\Rupiah::tampil($pesanan['online']) }}</dd></div>
                        <div><dt>Bagian dari total penjualan</dt><dd>{{ $pesanan['bagian'] }}</dd></div>
                    </dl>
                </x-card>
            </div>

            {{-- Analisis stok dan penjualan --}}
            <x-card judul="Analisis stok dan penjualan, 7 hari" ikon="table" id-judul="judul-analisis" class="s-beranda__analisis">
                <x-slot:aksi>
                    <x-button varian="secondary" ikon="download-simple" :href="route('beranda.analisis')" class="s-beranda__unduh" download
                        aria-label="Unduh analisis stok dan penjualan 7 hari (CSV)">Unduh</x-button>
                </x-slot:aksi>

                @if ($analisis->isEmpty())
                    <div class="s-kartu__kosong">
                        <p class="s-kartu__kosong-judul">Belum ada barang</p>
                        <p>Tambahkan barang di Data barang. Analisis dihitung dari penjualan 7 hari terakhir.</p>
                    </div>
                @else
                    <x-tabel judul="Analisis stok dan penjualan, 7 hari" :kolom="$kolomAnalisis">
                        @foreach ($analisis as $a)
                            <tr>
                                <td>
                                    <span class="s-barang">
                                        <span class="s-ubin-barang s-ubin-barang--kecil">
                                            @if ($a['gambar'])
                                                <img src="{{ $a['gambar'] }}" alt="{{ $a['nama'] }}" width="26" height="26" loading="lazy" decoding="async">
                                            @else
                                                <i class="ph-duotone ph-package" aria-hidden="true"></i>
                                            @endif
                                        </span>
                                        <span class="s-barang__teks">
                                            <span class="s-barang__nama">{{ $a['nama'] }}</span>
                                            @if ($a['kategori'])<span class="s-barang__detail">{{ $a['kategori'] }}</span>@endif
                                        </span>
                                    </span>
                                </td>
                                <td class="s-tabel__angka">{{ $a['terjual'] }}</td>
                                <td class="s-tabel__angka">{{ $a['rata'] }}</td>
                                <td class="s-tabel__angka s-tabel__redup">{{ $a['sisa'] }}</td>
                                <td class="s-tabel__angka s-beranda__cukup">
                                    @if ($a['cukup'] !== null)
                                        {{ $a['cukup'] }}
                                    @else
                                        <span aria-hidden="true">-</span><span class="visually-hidden">Tidak terhitung</span>
                                    @endif
                                </td>
                                <td><x-badge :varian="$a['varian']">{{ $a['saran_label'] }}</x-badge></td>
                            </tr>
                        @endforeach

                        <x-slot:hp>
                            @foreach ($analisis as $a)
                                <li class="s-analisis-hp">
                                    <span class="s-ubin-barang">
                                        @if ($a['gambar'])
                                            <img src="{{ $a['gambar'] }}" alt="{{ $a['nama'] }}" width="24" height="24" loading="lazy" decoding="async">
                                        @else
                                            <i class="ph-duotone ph-package" aria-hidden="true"></i>
                                        @endif
                                    </span>
                                    <span class="s-analisis-hp__teks">
                                        <span class="s-analisis-hp__atas">
                                            <span class="s-analisis-hp__nama">{{ $a['nama'] }}</span>
                                            <x-badge :varian="$a['varian']">{{ $a['saran_label'] }}</x-badge>
                                        </span>
                                        <span class="s-analisis-hp__detail">Terjual {{ $a['terjual'] }}, rata-rata {{ $a['rata'] }} per hari</span>
                                        <span class="s-analisis-hp__sisa">Sisa {{ $a['sisa'] }}@if ($a['cukup'] !== null), <strong>cukup untuk {{ $a['cukup'] }}</strong>@endif</span>
                                    </span>
                                </li>
                            @endforeach
                        </x-slot:hp>
                    </x-tabel>
                @endif

                <x-note netral class="s-beranda__rumus">
                    <span class="s-beranda__rumus-lengkap">{{ $penjelasan }}</span>
                    <span class="s-beranda__rumus-pendek">{{ $penjelasanPendek }}</span>
                </x-note>
            </x-card>

            {{-- Penjualan terakhir --}}
            <x-card judul="Penjualan terakhir" ikon="receipt" class="s-beranda__terakhir">
                <x-slot:aksi><x-button varian="text" :href="route('rekap')">Lihat rekap</x-button></x-slot:aksi>

                @if ($terakhir->isEmpty())
                    <div class="s-kartu__kosong">
                        <p class="s-kartu__kosong-judul">Belum ada penjualan</p>
                        <p>Penjualan dari Catat jual dan pesanan online yang selesai tampil di sini.</p>
                    </div>
                @else
                    <x-tabel judul="Penjualan terakhir" :kolom="$kolomTerakhir">
                        @foreach ($terakhir as $p)
                            <tr>
                                <td class="s-tabel__redup">{{ $p['waktu'] }}</td>
                                <td>{{ $p['barang'] }}</td>
                                <td>{{ $p['oleh'] }}</td>
                                <td><x-badge :varian="$p['online'] ? 'warn' : 'netral'" :titik="false">{{ $p['online'] ? 'Online' : 'Kasir' }}</x-badge></td>
                                <td class="s-tabel__angka s-beranda__total">{{ \App\Support\Rupiah::tampil($p['total']) }}</td>
                                <td><x-badge :varian="$p['tersimpan'] ? 'ok' : 'netral'">{{ $p['tersimpan'] ? 'Tersimpan' : 'Dibatalkan' }}</x-badge></td>
                            </tr>
                        @endforeach

                        <x-slot:hp>
                            @foreach ($terakhir as $p)
                                <li class="s-terakhir-hp">
                                    <span class="s-terakhir-hp__waktu">{{ $p['waktu'] }}</span>
                                    <span class="s-terakhir-hp__teks">
                                        <span class="s-terakhir-hp__barang">{{ $p['barang'] }}</span>
                                        <span class="s-terakhir-hp__oleh">{{ $p['oleh'] }}, {{ $p['online'] ? 'online' : 'kasir' }}</span>
                                    </span>
                                    <span class="s-terakhir-hp__kanan">
                                        <strong>{{ \App\Support\Rupiah::tampil($p['total']) }}</strong>
                                        <x-badge :varian="$p['tersimpan'] ? 'ok' : 'netral'" :titik="false" class="s-badge--kecil">{{ $p['tersimpan'] ? 'Tersimpan' : 'Dibatalkan' }}</x-badge>
                                    </span>
                                </li>
                            @endforeach
                        </x-slot:hp>
                    </x-tabel>
                @endif
            </x-card>
        </div>
    </div>
</x-app-shell>
