{{-- Rekap harian, mingguan, bulanan, tahunan (docs/desain/layar/rekap.md, screenshot/Rekap*). Khusus pemilik. --}}
@php
    $satuan = $periode->satuan();
    $galat = $errors->first('periode') ?: $errors->first('tanggal');
@endphp

<x-app-shell judul="Rekap">
    <div class="s-rekap">
        <x-page-head judul="Rekap" subjudul="Ringkasan uang dan barang per hari, minggu, bulan, atau tahun.">
            <x-slot:aksi>
                <x-button varian="dark" ikon="download-simple" :href="$tautanCetak">Unduh rekap</x-button>
            </x-slot:aksi>
        </x-page-head>

        <div class="s-rekap__atur">
            <x-segmented label="Jenis rekap" :pilihan="\App\Support\PeriodeRekap::JENIS" :tautan="$tab" :nilai="$periode->jenis" class="s-rekap__tab" />

            <div class="s-rekap-periode">
                <x-button varian="icon" ikon="caret-left" gaya-ikon="bold" :href="$sebelumnya"
                    aria-label="{{ $satuan }} sebelumnya" title="{{ $satuan }} sebelumnya" />

                {{-- Tombol periode membuka pemilih tanggal peramban (rekap.js); memilih tanggal memuat periode yang memuatnya. --}}
                <form method="GET" action="{{ route('rekap') }}" class="s-pilih-tanggal s-rekap-periode__pilih" data-s-pilih-tanggal>
                    @if ($periode->jenis !== \App\Support\PeriodeRekap::BAWAAN)
                        <input type="hidden" name="periode" value="{{ $periode->jenis }}">
                    @endif
                    <button type="button" class="s-tombol-tanggal" data-s-pilih-tanggal-buka>
                        <i class="ph-duotone ph-calendar-blank" aria-hidden="true"></i>
                        <span class="visually-hidden">Ganti periode rekap, sekarang </span>{{ $teksPeriode }}
                    </button>
                    <input type="date" name="tanggal" value="{{ $tanggalIso }}" max="{{ $batasTanggal }}" required
                        class="s-pilih-tanggal__isian" aria-label="Tanggal di dalam periode rekap" tabindex="-1">
                </form>

                @if ($berikutnya)
                    <x-button varian="icon" ikon="caret-right" gaya-ikon="bold" :href="$berikutnya"
                        aria-label="{{ $satuan }} berikutnya" title="{{ $satuan }} berikutnya" />
                @else
                    <x-button varian="icon" ikon="caret-right" gaya-ikon="bold" disabled
                        aria-label="{{ $satuan }} berikutnya belum ada" title="Periode berjalan" />
                @endif
            </div>
        </div>

        @if ($galat)
            <x-note class="s-rekap__pesan" role="status">{{ $galat }}</x-note>
        @endif

        <div class="s-rekap__isi">
            <div class="s-stat-grup s-rekap__stat">
                @foreach ($stat as $s)
                    <x-stat :ikon="$s['ikon']" :label="$s['label']" :nilai="$s['nilai']" :badge="$s['badge']" :varian-badge="$s['varian']"
                        :catatan="$s['catatan']" />
                @endforeach
            </div>

            <x-card :judul="$judulGrafik" ikon="chart-bar" class="s-rekap__grafik">
                <x-bar-chart :data="$grafik['data']" :aktif="$grafik['aktif']" :judul="$judulGrafik.', '.$teksPeriode" :kolom="$kolomGrafik" />
            </x-card>

            <x-rincian-bayar :rincian="$perMetode" judul="Pembayaran" />

            <div class="s-rekap__baris">
                <x-card judul="Paling laris" class="s-rekap__laku">
                    @if ($laku->isEmpty())
                        <div class="s-kartu__kosong">
                            <p class="s-kartu__kosong-judul">Belum ada penjualan</p>
                            <p>Tidak ada penjualan tersimpan pada periode ini.</p>
                        </div>
                    @else
                        <ol class="s-laku s-laku--rekap">
                            @foreach ($laku as $r)
                                <li class="s-laku__baris">
                                    <span class="s-ubin-barang s-ubin-barang--kecil">
                                        @if ($r['gambar'])
                                            <img src="{{ $r['gambar'] }}" alt="{{ $r['nama'] }}" width="28" height="28" loading="lazy" decoding="async">
                                        @else
                                            <i class="ph-duotone ph-package" aria-hidden="true"></i>
                                        @endif
                                    </span>
                                    <span class="s-laku__teks">
                                        <span class="s-laku__atas">
                                            <span class="s-laku__nama">{{ $r['nama'] }}</span>
                                            <span class="s-laku__nilai"><strong>{{ $r['nilai'] }}</strong></span>
                                        </span>
                                        <span class="s-laku__bilah" aria-hidden="true"><span style="width: {{ $r['persen'] }}%"></span></span>
                                        <span class="s-rekap__rincian">{{ $r['jumlah'] }}, {{ $r['transaksi'] }} transaksi</span>
                                    </span>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </x-card>

                <x-card judul="Pesanan online" class="s-rekap__pesanan">
                    <dl class="s-pengaturan-dl">
                        <div><dt>Selesai</dt><dd>{{ $pesanan['selesai'] }} pesanan</dd></div>
                        <div><dt>Dibatalkan</dt><dd>{{ $pesanan['dibatalkan'] }} pesanan</dd></div>
                    </dl>
                    <p class="s-kartu__catatan">Pesanan yang selesai sudah ikut dihitung di penjualan.</p>
                </x-card>

                @if ($perlu !== null)
                    <x-card judul="Perlu dipesan" class="s-rekap__perlu">
                        @if ($perlu->isNotEmpty())
                            <x-slot:aksi>
                                <x-button :href="route('pesan-pemasok')">Buat pesan</x-button>
                            </x-slot:aksi>
                        @endif

                        @if ($perlu->isEmpty())
                            <div class="s-kartu__kosong">
                                <p class="s-kartu__kosong-judul">Semua stok aman</p>
                                <p>Belum ada barang di bawah batas pesan.</p>
                            </div>
                        @else
                            <ul class="s-rekap-perlu">
                                @foreach ($perlu as $b)
                                    <li class="s-rekap-perlu__baris">
                                        <span class="s-ubin-barang s-ubin-barang--kecil">
                                            @if ($b['gambar'])
                                                <img src="{{ $b['gambar'] }}" alt="{{ $b['nama'] }}" width="28" height="28" loading="lazy" decoding="async">
                                            @else
                                                <i class="ph-duotone ph-package" aria-hidden="true"></i>
                                            @endif
                                        </span>
                                        <span class="s-rekap-perlu__nama">{{ $b['nama'] }}</span>
                                        <x-badge :varian="$b['habis'] ? 'bad' : 'warn'" :titik="false">{{ $b['sisa'] }}</x-badge>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        @unless ($hariIni)
                            <p class="s-kartu__catatan">{{ \App\Http\Controllers\RekapController::CATATAN_STOK_KINI }}</p>
                        @endunless
                    </x-card>
                @endif
            </div>
        </div>
    </div>
</x-app-shell>
