{{--
    Halaman galat (403, 404, 419, 429, 500). Pengguna yang sudah masuk melihatnya di dalam kerangka aplikasi
    (AksesDitolakLaptop.png); tamu melihat logo dan kartu yang sama di tengah halaman.
    Tidak pernah menampilkan detail teknis. kerangka=false untuk 500: kerangka butuh database, jadi halaman
    galat server dibuat sederhana supaya tetap tampil walau database bermasalah.
    Contoh:
        <x-galat kode="404" judul="Halaman tidak ditemukan" ikon="map-trifold" judul-kartu="Halaman ini tidak ada">
            Alamatnya mungkin salah ketik, atau datanya sudah tidak ada.
            <x-slot:aksi><x-button :href="url('/')">Ke halaman awal</x-button></x-slot:aksi>
        </x-galat>
    catatan: kalimat kecil di bawah tombol, bawaan "Kode {kode}.".
    Tanpa slot aksi: tombol kembali ke halaman awal peran (Beranda, Catat jual, atau Sisa stok pemasok), atau ke Masuk untuk tamu.
    nada: warn (ubin kuning, bawaan) atau netral (ubin daun).
--}}
@props(['kode', 'judul', 'ikon', 'judulKartu', 'catatan' => null, 'kerangka' => true, 'nada' => 'warn', 'aksi' => null])

@php
    $pengguna = $kerangka ? auth()->user() : null;
    $catatan ??= "Kode {$kode}.";
    $pakaiBawaan = ! ($aksi && $aksi->isNotEmpty());
    $bawaan = match (true) {
        ! $pakaiBawaan => null,
        $pengguna?->adalahPemilik() => ['url' => route('beranda'), 'ikon' => 'squares-four', 'teks' => 'Kembali ke Beranda'],
        $pengguna?->adalahPemasok() => ['url' => route('pemasok-saya.stok'), 'ikon' => 'package', 'teks' => 'Kembali ke Sisa stok'],
        $pengguna !== null => ['url' => route('jual'), 'ikon' => 'receipt', 'teks' => 'Kembali ke Catat jual'],
        default => ['url' => url('/'), 'ikon' => 'sign-in', 'teks' => 'Ke halaman masuk'],
    };
@endphp

@if ($pengguna)
    <x-app-shell :judul="$judul">
        <x-page-head :judul="$judul" />
        <x-card besar class="s-galat">
            <span @class(['s-galat__ubin', 's-galat__ubin--netral' => $nada === 'netral']) aria-hidden="true"><i class="ph-duotone ph-{{ $ikon }}"></i></span>
            <h2 class="s-galat__judul">{{ $judulKartu }}</h2>
            <p class="s-galat__teks">{{ $slot }}</p>
            <div class="s-galat__aksi">
                @if ($bawaan)
                    <x-button :href="$bawaan['url']" :ikon="$bawaan['ikon']">{{ $bawaan['teks'] }}</x-button>
                @else
                    {{ $aksi }}
                @endif
            </div>
            <p class="s-galat__catatan">{{ $catatan }}</p>
        </x-card>
    </x-app-shell>
@else
    <x-layouts.dasar :judul="$judul" class="s-badan-galat">
        <div class="s-galat-tamu">
            <a href="{{ url('/') }}" class="s-logo s-galat-tamu__logo" aria-label="WarungKita, halaman awal">
                <img src="{{ asset('aset/logo-warungkita.svg') }}" alt="" class="s-logo__gambar" width="36" height="36">
                <span class="s-logo__teks" aria-hidden="true">WarungKita</span>
            </a>
            <main id="isi-utama" class="s-kartu s-kartu--besar s-galat">
                <span @class(['s-galat__ubin', 's-galat__ubin--netral' => $nada === 'netral']) aria-hidden="true"><i class="ph-duotone ph-{{ $ikon }}"></i></span>
                <h1 class="s-galat__judul">{{ $judulKartu }}</h1>
                <p class="s-galat__teks">{{ $slot }}</p>
                <div class="s-galat__aksi">
                    @if ($bawaan)
                        <x-button :href="$bawaan['url']" :ikon="$bawaan['ikon']">{{ $bawaan['teks'] }}</x-button>
                    @else
                        {{ $aksi }}
                    @endif
                </div>
                <p class="s-galat__catatan">{{ $catatan }}</p>
            </main>
        </div>
    </x-layouts.dasar>
@endif
