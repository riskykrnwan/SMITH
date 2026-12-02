{{--
    Akses ditolak (docs/desain/layar/keamanan.md, screenshot baru/AksesDitolakLaptop.png).
    Pengguna yang masuk melihatnya di dalam kerangka aplikasi. Penolakan sudah dicatat ke log.
--}}
@php
    $pengguna = auth()->user();
    $pesan = $exception->getMessage();
    $khususPemilik = $pesan === '' || str_starts_with($pesan, 'Halaman ini khusus pemilik');
    $bukanPeran = $pesan === \App\Http\Middleware\PastikanPeran::PESAN_PERAN;
    $layar = \App\Support\Menu::namaLayar(request()->route()?->getName());
@endphp

@if ($pengguna)
    <x-galat kode="403" judul="Akses ditolak" ikon="lock-key" catatan="Kode 403. Percobaan ini tercatat."
        :judul-kartu="$khususPemilik ? 'Halaman ini khusus pemilik' : ($bukanPeran ? 'Halaman ini tidak tersedia' : 'Tindakan ini tidak diizinkan')">
        @if ($khususPemilik || $bukanPeran)
            Akun Anda ({{ $pengguna->labelPeran() }}) tidak punya akses ke
            <strong>{{ $layar ?? 'halaman ini' }}</strong>.@if ($khususPemilik) Bila perlu, minta pemilik toko membukakannya.@endif
        @else
            {{ $pesan }}
        @endif
    </x-galat>
@else
    <x-galat kode="403" judul="Akses ditolak" ikon="lock-key" judul-kartu="Akses ditolak">
        Silakan masuk dengan akun yang punya akses ke halaman ini.
    </x-galat>
@endif
