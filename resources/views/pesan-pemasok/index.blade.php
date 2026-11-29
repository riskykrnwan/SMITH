{{-- Pesan ke pemasok (docs/desain/layar/pesan-pemasok.md). Khusus pemilik. Halaman ini tidak menulis ke database. --}}
<x-app-shell judul="Pesan ke pemasok">
    <div class="s-pesan">
        <x-page-head judul="Pesan ke pemasok" subjudul="Barang di bawah batas, dikelompokkan per pemasok." />

        @if ($kelompok->isEmpty() && $tanpaPemasok->isEmpty())
            <x-card class="s-pesan__kosong">
                <span class="s-ubin"><i class="ph-duotone ph-check-circle" aria-hidden="true"></i></span>
                <p class="s-pesan__kosong-judul">Semua barang masih di atas batas pesan.</p>
                <p>Barang muncul di sini saat sisanya kurang dari batas pesan atau habis.</p>
                <x-button varian="secondary" :href="route('stok.index')">Lihat sisa stok</x-button>
            </x-card>
        @else
            <div class="s-pesan__kisi">
                @foreach ($kelompok as $k)
                    <section class="s-kartu s-pesan__kartu" aria-labelledby="pesan-{{ $k['pemasok']->id }}"
                        data-s-pesan data-pemasok="{{ $k['nama'] }}" data-toko="{{ $toko }}" data-nomor="{{ $k['nomor_wa'] }}">
                        <div class="s-pesan__kepala">
                            <span class="s-avatar s-avatar--hijau" aria-hidden="true">{{ $k['inisial'] }}</span>
                            <span class="s-pesan__pemasok">
                                <h2 id="pesan-{{ $k['pemasok']->id }}" class="s-kartu__judul">{{ $k['nama'] }}</h2>
                                <span>@if ($k['nomor'])WhatsApp <span class="s-pesan__nomor">{{ $k['nomor'] }}</span>@else Nomor WhatsApp belum diisi @endif</span>
                            </span>
                            <x-badge :titik="false">{{ count($k['barang']) }} barang</x-badge>
                        </div>

                        <ul class="s-pesan__daftar">
                            @foreach ($k['barang'] as $b)
                                <li class="s-pesan__baris" data-s-pesan-baris data-nama="{{ $b['nama'] }}" data-satuan="{{ $b['satuan'] }}">
                                    @include('pesan-pemasok._barang', ['b' => $b])
                                    <x-stepper :nama="$b['nama']" :nilai="$b['jumlah_angka']" :min="0" :satuan="$b['satuan']" class="s-pesan__stepper" />
                                </li>
                            @endforeach
                        </ul>

                        <div class="s-pesan__isi">
                            <span class="s-pesan__label" id="isi-pesan-{{ $k['pemasok']->id }}">Isi pesan</span>
                            <p class="s-pesan__gelembung" aria-labelledby="isi-pesan-{{ $k['pemasok']->id }}" aria-live="polite" data-s-pesan-teks>{{ $k['pesan'] }}</p>
                            @if ($k['url'])
                                <x-button penuh ikon="paper-plane-tilt" :href="$k['url']" target="_blank" rel="noopener noreferrer"
                                    class="s-pesan__kirim" data-s-pesan-kirim>Kirim lewat WhatsApp</x-button>
                            @else
                                <p class="s-pesan__tanpa-nomor">
                                    {{ $k['nomor'] ? 'Nomor WhatsApp pemasok ini belum lengkap.' : 'Pemasok ini belum punya nomor WhatsApp.' }}
                                    <a href="{{ route('pemasok.edit', $k['pemasok']) }}">Lengkapi nomor di Pemasok</a>
                                </p>
                            @endif
                        </div>
                    </section>
                @endforeach

                @if ($tanpaPemasok->isNotEmpty())
                    <section class="s-kartu s-pesan__kartu" aria-labelledby="pesan-tanpa-pemasok">
                        <div class="s-pesan__kepala">
                            <span class="s-ubin" aria-hidden="true"><i class="ph-duotone ph-truck"></i></span>
                            <span class="s-pesan__pemasok">
                                <h2 id="pesan-tanpa-pemasok" class="s-kartu__judul">Belum ada pemasok</h2>
                                <span>Pilih pemasok tetap supaya pesannya bisa dibuat.</span>
                            </span>
                            <x-badge :titik="false">{{ $tanpaPemasok->count() }} barang</x-badge>
                        </div>

                        <ul class="s-pesan__daftar">
                            @foreach ($tanpaPemasok as $b)
                                <li class="s-pesan__baris">
                                    @include('pesan-pemasok._barang', ['b' => $b])
                                    <x-button varian="text" :href="route('barang.edit', $b['id'])" aria-label="Pilih pemasok {{ $b['nama'] }}">Pilih pemasok</x-button>
                                </li>
                            @endforeach
                        </ul>

                        <x-button varian="secondary" penuh ikon="tag" :href="route('barang.index')" class="s-pesan__kirim">Buka Data barang</x-button>
                    </section>
                @endif
            </div>

            @if ($kelompok->isNotEmpty())
                <p class="s-pesan__catatan">Tombol membuka WhatsApp dengan pesan yang sudah terisi. Pesan baru terkirim setelah pemilik menekan kirim.</p>
            @endif
        @endif
    </div>
</x-app-shell>
