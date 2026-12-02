{{--
    Satu nota barang masuk, hanya dibaca. Pemilik (barang-masuk.md "Halaman nota") dan pemasok untuk notanya sendiri
    (pemasok-masuk.md "Riwayat kiriman"; tanpa nama pencatat).
--}}
@php
    $kembali ??= ['url' => route('barang-masuk'), 'label' => 'Barang masuk'];
    $tampilPencatat ??= true;
    $kolom = [
        'Barang',
        ['label' => 'Jumlah', 'kanan' => true],
        ['label' => 'Harga beli', 'kanan' => true],
        ['label' => 'Subtotal', 'kanan' => true],
    ];
@endphp

<x-app-shell :judul="$nota->judul()">
    <div class="s-riwayat">
        <x-page-head :judul="$nota->judul()" subjudul="Barang yang dicatat dari nota pemasok ini."
            :kembali="$kembali" />

        <section class="s-kartu s-riwayat__ringkas" aria-label="Ringkasan nota">
            <div class="s-riwayat__barang">
                <span class="s-riwayat__nama">
                    <strong>{{ $nota->pemasok->nama }}</strong>
                    <span>{{ $nota->teksTanggal() }}@if ($tampilPencatat), dicatat oleh {{ $nota->pencatat?->namaPendek() ?? '-' }}@endif</span>
                </span>
            </div>
            <p class="s-riwayat__angka">
                <span>Total</span>
                <strong>{{ \App\Support\Rupiah::tampil($nota->total) }}</strong>
            </p>
        </section>

        <section class="s-kartu s-riwayat__daftar" aria-labelledby="judul-isi-nota">
            <h2 id="judul-isi-nota" class="s-riwayat__judul">Barang di nota</h2>
            <x-tabel judul="Isi nota" :kolom="$kolom" class="s-riwayat__tabel">
                @foreach ($baris as $b)
                    <tr>
                        <td class="s-riwayat__kejadian">{{ $b['nama'] }}</td>
                        <td class="s-tabel__angka">{{ $b['jumlah'] }}</td>
                        <td class="s-tabel__angka">{{ $b['harga'] }}</td>
                        <td class="s-tabel__angka s-tabel__tebal">{{ $b['subtotal'] }}</td>
                    </tr>
                @endforeach

                <x-slot:hp>
                    @foreach ($baris as $b)
                        <x-tabel.baris-hp :nama="$b['nama']" :detail="$b['jumlah'].', '.$b['harga']" :nilai="$b['subtotal']" />
                    @endforeach
                </x-slot:hp>
            </x-tabel>
        </section>
    </div>
</x-app-shell>
