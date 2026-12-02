{{--
    Riwayat kiriman pemasok (docs/desain/layar/pemasok-masuk.md): nota barang masuk dari pemasok ini saja, terbaru dulu,
    10 nota per halaman. Harga di sini harga beli toko dari pemasok ini sendiri.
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
        <x-page-head judul="Riwayat kiriman" :subjudul="'Nota barang masuk dari '.$pemasok->nama.' yang dicatat '.$toko->nama.'.'" />

        @forelse ($nota as $n)
            <section class="s-kartu s-kiriman__nota" aria-labelledby="judul-nota-{{ $loop->index }}">
                <div class="s-kiriman__kepala">
                    <div>
                        <h2 id="judul-nota-{{ $loop->index }}" class="s-kartu__judul">{{ $n['judul'] }}</h2>
                        <p class="s-kartu__catatan">{{ $n['tanggal'] }}</p>
                    </div>
                    <p class="s-riwayat__angka s-kiriman__total">
                        <span>Total</span>
                        <strong>{{ $n['total'] }}</strong>
                    </p>
                </div>

                <x-tabel :judul="'Isi '.Str::lcfirst($n['judul'])" :kolom="$kolom" class="s-riwayat__tabel">
                    @foreach ($n['baris'] as $b)
                        <tr>
                            <td class="s-riwayat__kejadian">{{ $b['nama'] }}</td>
                            <td class="s-tabel__angka">{{ $b['jumlah'] }}</td>
                            <td class="s-tabel__angka">{{ $b['harga'] }}</td>
                            <td class="s-tabel__angka s-tabel__tebal">{{ $b['subtotal'] }}</td>
                        </tr>
                    @endforeach

                    <x-slot:hp>
                        @foreach ($n['baris'] as $b)
                            <x-tabel.baris-hp :nama="$b['nama']" :detail="$b['jumlah'].', '.$b['harga']" :nilai="$b['subtotal']" />
                        @endforeach
                    </x-slot:hp>
                </x-tabel>

                <div class="s-kiriman__buka">
                    <x-button varian="text" :href="$n['url']" aria-label="Buka {{ Str::lcfirst($n['judul']) }}, {{ $n['tanggal'] }}">Buka nota</x-button>
                </div>
            </section>
        @empty
            <x-card>
                <p class="s-stok__kosong-judul">{{ $daftar->currentPage() > 1 ? 'Tidak ada nota di halaman ini' : 'Belum ada kiriman' }}</p>
                <p class="teks-sekunder mb-0">Nota muncul di sini setelah toko mencatat barang masuk dari Anda.</p>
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
