{{--
    Riwayat kiriman pemasok (docs/desain/layar/pemasok-masuk.md): satu daftar gabungan terbaru dulu, 10 per halaman.
    Kiriman dari pemasok ini tampil dengan statusnya (Dikirim, Diterima, Diterima sebagian dengan "1 dari 2 karton",
    Ditolak dengan alasan, Dibatalkan) dan harga yang dipakai toko bila dikoreksi. Nota yang dicatat pemilik sendiri
    berlabel "Dicatat toko". Harga di sini harga beli toko dari pemasok ini sendiri.
--}}
@php
    $kolom = [
        'Barang',
        ['label' => 'Jumlah', 'kanan' => true],
        ['label' => 'Harga beli', 'kanan' => true],
        ['label' => 'Subtotal', 'kanan' => true],
    ];
@endphp

<x-app-shell judul="Riwayat kiriman">
    <div class="s-kiriman">
        <x-page-head judul="Riwayat kiriman" :subjudul="'Kiriman Anda dan nota barang masuk dari '.$pemasok->nama.' yang dicatat '.$toko->nama.'.'">
            <x-slot:aksi>
                <x-button ikon="paper-plane-tilt" :href="route('pemasok-saya.kirim')">Kirim barang</x-button>
            </x-slot:aksi>
        </x-page-head>

        @forelse ($riwayat as $n)
            <section @class(['s-kartu', 's-kiriman__nota' => $n['jenis'] === 'nota', 's-kiriman__kiriman' => $n['jenis'] === 'kiriman'])
                aria-labelledby="judul-nota-{{ $loop->index }}">
                <div class="s-kiriman__kepala">
                    <div>
                        <h2 id="judul-nota-{{ $loop->index }}" class="s-kartu__judul">{{ $n['judul'] }}</h2>
                        <p class="s-kartu__catatan s-kiriman__status">
                            <span>{{ $n['tanggal'] }}</span>
                            <x-badge :varian="$n['varian']">{{ $n['label'] }}</x-badge>
                        </p>
                    </div>
                    <p class="s-riwayat__angka s-kiriman__total">
                        <span>Total</span>
                        <strong>{{ $n['total'] }}</strong>
                    </p>
                </div>

                @if ($n['alasan'])
                    <x-note bahaya ikon="x-circle">Alasan ditolak: {{ $n['alasan'] }}</x-note>
                @endif

                <x-tabel :judul="'Isi '.Str::lcfirst($n['judul'])" :kolom="$kolom" class="s-riwayat__tabel">
                    @foreach ($n['baris'] as $b)
                        <tr>
                            <td class="s-riwayat__kejadian">{{ $b['nama'] }}</td>
                            <td class="s-tabel__angka">{{ $b['jumlah'] }}</td>
                            <td class="s-tabel__angka">
                                {{ $b['harga'] }}
                                @if ($b['koreksi'])<span class="s-kiriman__koreksi">{{ $b['koreksi'] }}</span>@endif
                            </td>
                            <td class="s-tabel__angka s-tabel__tebal">{{ $b['subtotal'] }}</td>
                        </tr>
                    @endforeach

                    <x-slot:hp>
                        @foreach ($n['baris'] as $b)
                            <x-tabel.baris-hp :nama="$b['nama']" :detail="$b['jumlah'].', '.$b['harga'].($b['koreksi'] ? '. '.$b['koreksi'] : '')" :nilai="$b['subtotal']" />
                        @endforeach
                    </x-slot:hp>
                </x-tabel>

                <div class="s-kiriman__buka">
                    <x-button varian="text" :href="$n['url']" aria-label="Buka {{ Str::lcfirst($n['judul']) }}, {{ $n['tanggal'] }}">
                        {{ $n['jenis'] === 'nota' ? 'Buka nota' : 'Buka kiriman' }}
                    </x-button>
                </div>
            </section>
        @empty
            <x-card>
                <p class="s-stok__kosong-judul">{{ $daftar->currentPage() > 1 ? 'Tidak ada nota di halaman ini' : 'Belum ada kiriman' }}</p>
                <p class="teks-sekunder mb-0">Kiriman muncul di sini setelah Anda mengirim barang lewat Kirim barang, atau setelah toko mencatat barang masuk dari Anda.</p>
            </x-card>
        @endforelse

        @if ($daftar->lastPage() > 1)
            <nav class="s-kiriman__halaman" aria-label="Halaman riwayat kiriman">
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
