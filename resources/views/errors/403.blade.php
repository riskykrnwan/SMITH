{{--
    Akses ditolak (docs/desain/layar/keamanan.md, screenshot baru/AksesDitolakLaptop.png).
    Pengguna yang masuk melihatnya di dalam kerangka aplikasi. Penolakan sudah dicatat ke log.
--}}
@php
    $pengguna = auth()->user();
    $pesan = $exception->getMessage();
    $khususPemilik = $pesan === '' || str_starts_with($pesan, 'Halaman ini khusus pemilik');
    $layar = \App\Support\Menu::namaLayar(request()->route()?->getName());
@endphp

@if ($pengguna)
    <x-app-shell judul="Akses ditolak">
        <x-page-head judul="Akses ditolak" />

        <x-card besar class="s-ditolak">
            <span class="s-ditolak__ubin" aria-hidden="true"><i class="ph-duotone ph-lock-key"></i></span>
            <h2 class="s-ditolak__judul">{{ $khususPemilik ? 'Halaman ini khusus pemilik' : 'Tindakan ini tidak diizinkan' }}</h2>
            <p class="s-ditolak__teks">
                @if ($khususPemilik)
                    Akun Anda ({{ $pengguna->adalahPemilik() ? 'Pemilik' : 'Pekerja' }}) tidak punya akses ke
                    <strong>{{ $layar ?? 'halaman ini' }}</strong>. Bila perlu, minta pemilik toko membukakannya.
                @else
                    {{ $pesan }}
                @endif
            </p>
            @if ($pengguna->adalahPemilik())
                <x-button :href="route('beranda')" ikon="squares-four">Kembali ke Beranda</x-button>
            @else
                <x-button :href="route('jual')" ikon="receipt">Kembali ke Catat jual</x-button>
            @endif
            <p class="s-ditolak__catatan">Kode 403. Percobaan ini tercatat.</p>
        </x-card>
    </x-app-shell>
@else
    <x-layouts.dasar judul="Akses ditolak">
        <main class="s-galat-tamu">
            <h1>Akses ditolak</h1>
            <p class="teks-sekunder">Kode 403. Silakan masuk dengan akun yang punya akses.</p>
            <x-button :href="route('masuk')">Masuk</x-button>
        </main>
    </x-layouts.dasar>
@endif
