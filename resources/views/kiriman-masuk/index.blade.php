{{--
    Kiriman masuk (docs/desain/layar/kiriman-masuk.md). Pemilik dan pekerja. Pola kartu Pesanan online.
    Tab: Menunggu (status Dikirim, angkanya sama dengan lencana menu) dan Sudah diproses.
    Total rupiah hanya untuk pemilik; data pekerja tidak memuat harga sama sekali.
--}}
<x-app-shell judul="Kiriman masuk">
    <div class="s-kiriman-masuk">
        <x-page-head judul="Kiriman masuk" subjudul="Barang yang dikirim pemasok lewat akunnya. Stok bertambah setelah kiriman diterima." />

        <x-segmented label="Status kiriman" :pilihan="\App\Http\Controllers\KirimanMasukController::SEGMEN" :angka="$angka" :nilai="$status" putih
            :tautan="['menunggu' => route('kiriman-masuk.index'), 'selesai' => route('kiriman-masuk.index', ['status' => 'selesai'])]" />

        @if ($kartu->isEmpty())
            <x-card>
                <p class="s-kartu__kosong-judul">{{ $status === 'menunggu' ? 'Tidak ada kiriman yang menunggu' : 'Belum ada kiriman yang diproses' }}</p>
                <p class="teks-sekunder mb-0">Kiriman muncul di sini saat pemasok yang punya akun masuk mengirim barang.</p>
            </x-card>
        @else
            <ul class="s-pesanan__kartu-daftar s-kiriman-masuk__daftar">
                @foreach ($kartu as $k)
                    <li>
                        <a href="{{ $k['url'] }}" class="s-pesanan-kartu">
                            <span class="s-pesanan-kartu__atas">
                                <b class="s-pesanan-kartu__nama">{{ $k['pemasok'] }}</b>
                                <x-badge :varian="$k['varian']">{{ $k['label'] }}</x-badge>
                            </span>
                            <span class="s-pesanan-kartu__kode"><span>{{ $k['judul'] }}</span><span>{{ $k['tanggal'] }}</span></span>
                            <span class="s-pesanan-kartu__bawah">
                                <span class="s-pesanan-kartu__barang">{{ $k['barang'] }}</span>
                                @if ($pemilik)
                                    <b class="s-pesanan-kartu__total">{{ $k['total'] }}</b>
                                @endif
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($daftar->lastPage() > 1)
            <nav class="s-kiriman__halaman" aria-label="Halaman kiriman masuk">
                @if ($daftar->previousPageUrl())
                    <x-button varian="secondary" ikon="caret-left" gaya-ikon="bold" :href="$daftar->previousPageUrl()">Lebih baru</x-button>
                @endif
                <span class="s-kiriman__posisi">Halaman {{ $daftar->currentPage() }} dari {{ $daftar->lastPage() }}</span>
                @if ($daftar->nextPageUrl())
                    <x-button varian="secondary" :href="$daftar->nextPageUrl()">Lebih lama</x-button>
                @endif
            </nav>
        @endif
    </div>
</x-app-shell>
