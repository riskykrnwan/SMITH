{{--
    Detail satu kiriman untuk pemasok (docs/desain/layar/kirim-barang.md). Selama berstatus Dikirim: Ubah dan Batalkan.
    Setelah diterima, ditolak, atau dibatalkan: hanya baca. Harga yang dikoreksi toko ditulis di bawah harganya.
--}}
@php
    $kolom = [
        'Barang',
        ['label' => 'Jumlah', 'kanan' => true],
        ['label' => 'Harga beli', 'kanan' => true],
        ['label' => 'Subtotal', 'kanan' => true],
    ];
@endphp

<x-app-shell :judul="$kiriman->judul()">
    <div class="s-riwayat s-kirim-detail">
        <x-page-head :judul="$kiriman->judul()" :subjudul="'Kiriman ke '.$toko->nama.'.'"
            :kembali="['url' => route('pemasok-saya.kiriman'), 'label' => 'Riwayat kiriman']" />

        @if (session('kiriman_kabar'))
            <x-toast>{{ session('kiriman_kabar') }}</x-toast>
        @endif
        @if (session('kiriman_galat'))
            <x-note bahaya ikon="warning" role="alert">{{ session('kiriman_galat') }}</x-note>
        @endif

        <section class="s-kartu s-riwayat__ringkas" aria-label="Ringkasan kiriman">
            <div class="s-riwayat__barang">
                <span class="s-riwayat__nama">
                    <strong class="s-kiriman__status">Dikirim {{ $kiriman->teksTanggal() }} <x-badge :varian="$kiriman->varian()">{{ $kiriman->label() }}</x-badge></strong>
                    <span>{{ $kiriman->catatan ? 'Catatan: '.$kiriman->catatan : 'Tanpa catatan' }}</span>
                </span>
            </div>
            <p class="s-riwayat__angka">
                <span>Total</span>
                <strong>{{ $total }}</strong>
            </p>
        </section>

        @switch ($kiriman->status)
            @case (\App\Models\Kiriman::DIKIRIM)
                <x-note>Menunggu diperiksa toko. Anda masih bisa mengubah atau membatalkan kiriman ini.</x-note>
                @break
            @case (\App\Models\Kiriman::DITERIMA)
                <x-note ikon="check-circle">Diterima toko. Stok toko sudah bertambah.</x-note>
                @break
            @case (\App\Models\Kiriman::SEBAGIAN)
                <x-note ikon="check-circle">Diterima sebagian. Stok toko bertambah sesuai jumlah yang diterima.</x-note>
                @break
            @case (\App\Models\Kiriman::DITOLAK)
                <x-note bahaya ikon="x-circle">Ditolak toko. Alasan: {{ $kiriman->alasan_tolak }}</x-note>
                @break
            @case (\App\Models\Kiriman::DIBATALKAN)
                <x-note netral ikon="x-circle">Anda membatalkan kiriman ini.</x-note>
                @break
        @endswitch

        <section class="s-kartu s-riwayat__daftar" aria-labelledby="judul-isi-kiriman">
            <h2 id="judul-isi-kiriman" class="s-riwayat__judul">Barang di kiriman</h2>
            <x-tabel judul="Isi kiriman" :kolom="$kolom" class="s-riwayat__tabel">
                @foreach ($baris as $b)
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
                    @foreach ($baris as $b)
                        <x-tabel.baris-hp :nama="$b['nama']" :detail="$b['jumlah'].', '.$b['harga'].($b['koreksi'] ? '. '.$b['koreksi'] : '')" :nilai="$b['subtotal']" />
                    @endforeach
                </x-slot:hp>
            </x-tabel>
        </section>

        @if ($kiriman->terbuka())
            <div class="s-kirim__aksi">
                <x-button varian="secondary" ikon="pencil-simple" :href="route('pemasok-saya.kirim.ubah', $kiriman)">Ubah kiriman</x-button>
                <x-button varian="bahaya" data-bs-toggle="modal" data-bs-target="#dialog-batal-kiriman">Batalkan kiriman</x-button>
            </div>

            <x-modal id="dialog-batal-kiriman" judul="Batalkan {{ Str::lcfirst($kiriman->judul()) }}?">
                <p>Toko tidak akan memeriksa kiriman ini lagi. Kiriman yang dibatalkan tidak bisa dikirim ulang; buat kiriman baru bila perlu.</p>
                <form method="POST" action="{{ route('pemasok-saya.kirim.batal', $kiriman) }}" id="form-batal-kiriman">
                    @csrf
                </form>
                <x-slot:aksi>
                    <x-button type="submit" form="form-batal-kiriman" varian="bahaya" penuh data-teks-memuat="Membatalkan…">Batalkan kiriman</x-button>
                    <x-button varian="text" data-bs-dismiss="modal">Kembali</x-button>
                </x-slot:aksi>
            </x-modal>
        @endif
    </div>
</x-app-shell>
