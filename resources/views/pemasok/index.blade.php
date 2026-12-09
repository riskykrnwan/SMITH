{{-- Pemasok (docs/desain/layar/pemasok.md). Khusus pemilik. --}}
@php
    $kolom = ['Nama', 'WhatsApp', 'Barang yang dipasok', 'Akun masuk', 'Kabari otomatis', ['label' => 'Aksi', 'tersembunyi' => true]];
    $labelAkun = ['aktif' => ['Aktif', 'ok'], 'nonaktif' => ['Nonaktif', 'netral']];
@endphp

<x-app-shell judul="Pemasok">
    <div class="s-pemasok">
        <x-page-head judul="Pemasok" subjudul="Dipakai saat mencatat barang masuk dan mengirim pesan." />

        @if ($kabar)
            <x-note ikon="check-circle" role="status" class="s-pemasok__kabar">{{ $kabar }}</x-note>
        @endif

        <section class="s-kartu s-pemasok__kartu" aria-labelledby="judul-daftar-pemasok">
            <div class="s-pemasok__kepala">
                <h2 id="judul-daftar-pemasok" class="s-kartu__judul">{{ $pemasok->count() }} pemasok</h2>
                <x-button ikon="plus" gaya-ikon="bold" :href="route('pemasok.create')">Tambah pemasok</x-button>
            </div>

            @if ($pemasok->isEmpty())
                <div class="s-pemasok__kosong">
                    <p class="s-pemasok__kosong-judul">Belum ada pemasok</p>
                    <p>Tambahkan pemasok supaya barang masuk bisa dicatat dan pesan ke pemasok bisa dikirim lewat WhatsApp.</p>
                </div>
            @else
                <x-tabel judul="Daftar pemasok" :kolom="$kolom" class="s-pemasok__tabel">
                    @foreach ($pemasok as $p)
                        <tr>
                            <td>
                                <span class="s-pemasok__nama">
                                    <span @class(['s-avatar', 's-avatar--kecil', 's-avatar--hijau' => $p['warna'] === 'hijau']) aria-hidden="true">{{ $p['inisial'] }}</span>
                                    <b>{{ $p['nama'] }}</b>
                                </span>
                            </td>
                            <td class="s-pemasok__nomor">
                                @if ($p['nomor'])
                                    {{ $p['nomor'] }}
                                @else
                                    <a href="{{ route('pemasok.edit', $p['pemasok']) }}" class="s-pemasok__lengkapi">Lengkapi nomor</a>
                                @endif
                                @if ($p['jadwal'])
                                    <span class="s-pemasok__jadwal">Kirim {{ $p['jadwal'] }}</span>
                                @endif
                            </td>
                            <td>
                                @if ($p['barang'])
                                    {{ $p['barang'] }}
                                @else
                                    <span class="s-tabel__redup">Belum ada barang</span>
                                @endif
                            </td>
                            <td>
                                <span class="s-pemasok__akun">
                                    @if ($p['akun'])
                                        <x-badge :varian="$labelAkun[$p['akun']][1]">{{ $labelAkun[$p['akun']][0] }}</x-badge>
                                        <a href="{{ route('pemasok.akun', $p['pemasok']) }}" aria-label="Atur akun masuk {{ $p['nama'] }}">Atur akun</a>
                                    @else
                                        <span class="s-tabel__redup">Belum ada akun</span>
                                        <a href="{{ route('pemasok.akun', $p['pemasok']) }}" aria-label="Buat akun masuk untuk {{ $p['nama'] }}">Buat akun masuk</a>
                                    @endif
                                </span>
                            </td>
                            <td>
                                @include('pemasok._kabari', ['p' => $p])
                            </td>
                            <td class="s-tabel__aksi">
                                <x-button varian="text" :href="route('pemasok.edit', $p['pemasok'])" aria-label="Ubah {{ $p['nama'] }}">Ubah</x-button>
                            </td>
                        </tr>
                    @endforeach

                    <x-slot:hp>
                        @foreach ($pemasok as $p)
                            <li class="s-pemasok__baris">
                                <span @class(['s-avatar', 's-avatar--hijau' => $p['warna'] === 'hijau']) aria-hidden="true">{{ $p['inisial'] }}</span>
                                <span class="s-pemasok__teks">
                                    <b>{{ $p['nama'] }}</b>
                                    @if ($p['nomor'])
                                        <span>{{ $p['nomor'] }}</span>
                                    @else
                                        <a href="{{ route('pemasok.edit', $p['pemasok']) }}" class="s-pemasok__lengkapi">Lengkapi nomor</a>
                                    @endif
                                    <span>{{ $p['barang'] ?? 'Belum ada barang' }}</span>
                                    @if ($p['jadwal'])
                                        <span>Kirim {{ $p['jadwal'] }}</span>
                                    @endif
                                    <span class="s-pemasok__akun">
                                        @if ($p['akun'])
                                            <x-badge :varian="$labelAkun[$p['akun']][1]" :titik="false">Akun {{ Str::lower($labelAkun[$p['akun']][0]) }}</x-badge>
                                            <a href="{{ route('pemasok.akun', $p['pemasok']) }}" aria-label="Atur akun masuk {{ $p['nama'] }}">Atur akun</a>
                                        @else
                                            <span>Belum ada akun</span>
                                            <a href="{{ route('pemasok.akun', $p['pemasok']) }}" aria-label="Buat akun masuk untuk {{ $p['nama'] }}">Buat akun masuk</a>
                                        @endif
                                    </span>
                                    @include('pemasok._kabari', ['p' => $p])
                                </span>
                                <x-button varian="text" :href="route('pemasok.edit', $p['pemasok'])" aria-label="Ubah {{ $p['nama'] }}">Ubah</x-button>
                            </li>
                        @endforeach
                    </x-slot:hp>
                </x-tabel>
            @endif
        </section>
    </div>
</x-app-shell>
