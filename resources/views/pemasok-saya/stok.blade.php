{{--
    Sisa stok untuk pemasok (docs/desain/layar/pemasok-masuk.md). Hanya barang yang pemasok langganannya adalah
    pemasok ini. Hanya baca: tanpa harga, penjualan, riwayat, atau tombol ubah.
--}}
<x-app-shell judul="Sisa stok">
    <div class="s-stok">
        <x-page-head judul="Sisa stok" :subjudul="'Barang yang Anda pasok ke '.$toko->nama.'. Dihitung otomatis dari penjualan dan barang masuk.'" />

        <section class="s-kartu s-stok__daftar" aria-labelledby="judul-barang-pemasok">
            <div class="s-stok__kepala">
                <h2 id="judul-barang-pemasok" class="s-stok__judul">{{ $baris->count() }} barang</h2>
                <span class="s-stok__tombol">
                    @if ($hubungi)
                        <x-button varian="secondary" ikon="whatsapp-logo" :href="$hubungi" target="_blank" rel="noopener">Hubungi toko</x-button>
                    @else
                        <x-button varian="secondary" ikon="whatsapp-logo" disabled aria-describedby="ket-hubungi-toko">Hubungi toko</x-button>
                    @endif
                    @if ($baris->isNotEmpty())
                        <x-button ikon="paper-plane-tilt" :href="route('pemasok-saya.kirim')">Kirim barang</x-button>
                    @endif
                </span>
            </div>
            @unless ($hubungi)
                <p id="ket-hubungi-toko" class="s-kartu__catatan">Nomor WhatsApp toko belum diisi pemilik, jadi tombol Hubungi toko belum bisa dipakai.</p>
            @endunless

            @if ($baris->isEmpty())
                <div class="s-stok__kosong">
                    <p class="s-stok__kosong-judul">Belum ada barang</p>
                    <p class="teks-sekunder mb-0">Barang muncul di sini setelah pemilik toko memilih Anda sebagai pemasok barang itu.</p>
                </div>
            @else
                <x-tabel judul="Sisa stok barang Anda" :kolom="['Barang', ['label' => 'Sisa', 'kanan' => true], 'Status']">
                    @foreach ($baris as $b)
                        <tr>
                            <td>
                                <span class="s-barang">
                                    <span class="s-ubin-barang s-ubin-barang--kecil">
                                        @if ($b['gambar'])
                                            <img src="{{ $b['gambar'] }}" alt="{{ $b['nama'] }}" width="28" height="28" loading="lazy" decoding="async">
                                        @else
                                            <i class="ph-duotone ph-package" aria-hidden="true"></i>
                                        @endif
                                    </span>
                                    <span class="s-barang__nama">{{ $b['nama'] }}</span>
                                </span>
                            </td>
                            <td class="s-tabel__angka s-tabel__tebal">{{ $b['sisa'] }}</td>
                            <td><x-badge :varian="$b['varian']">{{ $b['label'] }}</x-badge></td>
                        </tr>
                    @endforeach

                    <x-slot:hp>
                        @foreach ($baris as $b)
                            <x-tabel.baris-hp :gambar="$b['gambar']" :nama="$b['nama']" :detail="$b['sisa']">
                                <x-badge :varian="$b['varian']" :titik="false">{{ $b['label'] }}</x-badge>
                            </x-tabel.baris-hp>
                        @endforeach
                    </x-slot:hp>
                </x-tabel>
            @endif
        </section>
    </div>
</x-app-shell>
