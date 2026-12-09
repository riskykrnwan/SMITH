{{--
    Pemberitahuan (docs/desain/layar/pemberitahuan.md). Semua peran. Hanya milik pengguna yang masuk, terbaru dulu,
    20 per halaman. Membuka satu pemberitahuan menandainya sudah dibaca, lalu membuka tujuannya.
--}}
<x-app-shell judul="Pemberitahuan">
    <div class="s-kabar">
        <x-page-head judul="Pemberitahuan" :subjudul="$belum > 0 ? $belum.' belum dibaca.' : 'Semua sudah dibaca.'">
            @if ($belum > 0)
                <x-slot:aksi>
                    <form method="POST" action="{{ route('pemberitahuan.baca-semua') }}">
                        @csrf
                        <x-button type="submit" varian="secondary" ikon="checks">Tandai semua sudah dibaca</x-button>
                    </form>
                </x-slot:aksi>
            @endif
        </x-page-head>

        @if ($daftar->isEmpty())
            <x-card>
                <p class="s-kartu__kosong-judul">{{ $daftar->currentPage() > 1 ? 'Tidak ada pemberitahuan di halaman ini' : 'Belum ada pemberitahuan' }}</p>
                <p class="teks-sekunder mb-0">Pemberitahuan muncul di sini, misalnya saat stok menipis atau ada kiriman dari pemasok.</p>
            </x-card>
        @else
            <ul class="s-kartu s-kabar__daftar">
                @foreach ($daftar as $p)
                    <li>
                        <form method="POST" action="{{ route('pemberitahuan.buka', $p->id) }}">
                            @csrf
                            <button type="submit" @class(['s-kabar__baris', 'is-baru' => ! $p->sudahDibaca()]) data-s-memuat-diam>
                                <span class="s-ubin"><i class="ph-duotone ph-{{ $p->ikon() }}" aria-hidden="true"></i></span>
                                <span class="s-kabar__teks">
                                    <b>{{ $p->judul }}</b>
                                    <span>{{ $p->isi }}</span>
                                </span>
                                <span class="s-kabar__waktu">
                                    {{ $p->teksWaktu() }}
                                    @unless ($p->sudahDibaca())
                                        <x-badge varian="warn">Baru</x-badge>
                                    @endunless
                                </span>
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($daftar->lastPage() > 1)
            <nav class="s-kiriman__halaman" aria-label="Halaman pemberitahuan">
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
