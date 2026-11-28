{{--
    Sakelar hidup/mati yang langsung menyimpan: form kecil berisi tombol role="switch". Tanpa skrip pun berfungsi
    (mengetuk tombol mengirim nilai kebalikannya). komponen.js tetap mencegah kirim ganda; data-s-memuat-diam
    membuat isi tombol tidak diganti ikon putar supaya bentuk sakelar tetap.
    Contoh:
        <x-sakelar :action="route('pengaturan.pesanan-online')" name="terima" :aktif="$toko->terima_pesanan_online"
            label="Terima pesanan online" />
--}}
@props(['action', 'name', 'aktif' => false, 'label', 'method' => 'PUT'])

<form method="POST" action="{{ $action }}" {{ $attributes->class('s-sakelar-form') }}>
    @csrf
    @method($method)
    <input type="hidden" name="{{ $name }}" value="{{ $aktif ? '0' : '1' }}">
    <button type="submit" role="switch" aria-checked="{{ $aktif ? 'true' : 'false' }}" aria-label="{{ $label }}"
        class="s-sakelar" data-s-memuat-diam>
        <span class="s-sakelar__tombol" aria-hidden="true"></span>
    </button>
</form>
