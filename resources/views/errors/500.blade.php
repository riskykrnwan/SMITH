{{-- 500: galat server. Tanpa detail teknis dan tanpa kerangka (kerangka butuh database). --}}
<x-galat kode="500" judul="Terjadi kesalahan" ikon="warning-circle" judul-kartu="Ada masalah di server" :kerangka="false">
    Maaf, permintaan Anda belum bisa diproses. Data yang sudah tersimpan tetap aman. Coba lagi beberapa saat lagi.
    <x-slot:aksi><x-button :href="url('/')" ikon="house">Ke halaman awal</x-button></x-slot:aksi>
</x-galat>
