{{--
    Toast: pesan singkat di atas tengah layar setelah sebuah aksi (mis. "Anda sudah keluar." di halaman Masuk).
    Dibacakan pembaca layar (role="status"), hilang sendiri setelah 5 detik atau lewat tombol tutup (komponen.js).
    Contoh:
        <x-toast>Anda sudah keluar.</x-toast>
--}}
@props(['ikon' => 'check-circle'])

<div {{ $attributes->class('s-toast') }} role="status" data-s-toast>
    <i class="ph-duotone ph-{{ $ikon }} s-toast__ikon" aria-hidden="true"></i>
    <span class="s-toast__teks">{{ $slot }}</span>
    <button type="button" class="s-toast__tutup" data-s-toast-tutup aria-label="Tutup pesan">
        <i class="ph-bold ph-x" aria-hidden="true"></i>
    </button>
</div>
