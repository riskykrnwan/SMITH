{{--
    419: token form tidak cocok (halaman terlalu lama terbuka). Form tidak diproses, jadi tidak ada yang tersimpan.
    Tamu yang sesinya berakhir tidak sampai ke sini: bootstrap/app.php mengarahkannya ke Masuk dengan lembar "Sesi berakhir".
--}}
@php
    $kembali = url()->previous();
    $kembali = str_starts_with($kembali, url('/')) ? $kembali : url('/');
@endphp
<x-galat kode="419" judul="Halaman kedaluwarsa" ikon="clock-countdown" nada="netral" judul-kartu="Isian tadi belum tersimpan">
    Halaman ini sudah terlalu lama terbuka, jadi isian tadi tidak diproses. Muat ulang halaman lalu coba lagi.
    <x-slot:aksi><x-button :href="$kembali" ikon="arrow-clockwise">Muat ulang halaman</x-button></x-slot:aksi>
</x-galat>
