{{-- Rekap harian (docs/desain/layar/rekap.md, screenshot/Rekap*). Khusus pemilik. --}}
<x-app-shell judul="Rekap harian">
    <div class="s-rekap">
        <x-page-head judul="Rekap harian" subjudul="Ringkasan uang dan barang dalam satu hari." class="s-rekap__kepala">
            <x-slot:aksi>
                {{-- Tombol tanggal membuka pemilih tanggal peramban (rekap.js); memilih tanggal memuat ulang rekap. --}}
                <form method="GET" action="{{ route('rekap') }}" class="s-pilih-tanggal" data-s-pilih-tanggal>
                    <button type="button" class="s-tombol-tanggal" data-s-pilih-tanggal-buka>
                        <i class="ph-duotone ph-calendar-blank" aria-hidden="true"></i>
                        <span class="visually-hidden">Ganti tanggal rekap, sekarang </span>{{ $tanggalTeks }}
                    </button>
                    <input type="date" name="tanggal" value="{{ $tanggalIso }}" max="{{ $batasTanggal }}" required
                        class="s-pilih-tanggal__isian" aria-label="Tanggal rekap" tabindex="-1">
                </form>
                <x-button varian="dark" ikon="download-simple" :href="route('rekap.cetak', ['tanggal' => $tanggalIso])" class="s-rekap__unduh">
                    Unduh rekap
                </x-button>
            </x-slot:aksi>
        </x-page-head>

        @error('tanggal')
            <x-note class="s-rekap__pesan" role="status">{{ $message }}</x-note>
        @enderror

        <div class="s-rekap__isi">
            <div class="s-stat-grup s-rekap__stat">
                @foreach ($stat as $s)
                    <x-stat :ikon="$s['ikon']" :label="$s['label']" :nilai="$s['nilai']" :catatan="$s['catatan']" />
                @endforeach
            </div>

            <x-rincian-bayar :rincian="$perMetode" judul="Pembayaran" />

            <div class="s-rekap__baris">
                <x-card judul="Paling sering dibeli" class="s-rekap__laku">
                    @if ($laku->isEmpty())
                        <div class="s-kartu__kosong">
                            <p class="s-kartu__kosong-judul">Belum ada penjualan</p>
                            <p>{{ $hariIni ? 'Barang yang paling sering dibeli hari ini tampil di sini.' : 'Tidak ada penjualan tersimpan pada tanggal ini.' }}</p>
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
                                            <span class="s-laku__nilai"><strong>{{ $r['transaksi'] }}</strong> transaksi</span>
                                        </span>
                                        <span class="s-laku__bilah" aria-hidden="true"><span style="width: {{ $r['persen'] }}%"></span></span>
                                    </span>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </x-card>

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
            </div>
        </div>
    </div>
</x-app-shell>
