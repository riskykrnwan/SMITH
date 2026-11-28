{{--
    Dialog Bayar (tahap 6, docs/desain/layar/jual.md "Bayar"): total besar, metode Tunai/QRIS/Transfer, uang diterima
    dengan tombol cepat dan kembalian (tunai), atau pengingat cek uang masuk (QRIS, transfer). Perilaku di
    resources/js/bayar.js. Isian ikut form lain lewat atribut form, jadi dialog boleh berada di luar form itu.
    Server menghitung ulang total dan menolak uang kurang; angka di dialog hanya pratinjau.
    Contoh:
        <x-dialog-bayar form="pesanan" tombol="Simpan penjualan" />                       (total diisi jual.js)
        <x-dialog-bayar form="form-selesai" :total="38000" tombol="Tandai selesai" judul="Pembayaran pesanan" />
--}}
@props([
    'id' => 'dialog-bayar',
    'form',
    'total' => null,
    'judul' => 'Bayar',
    'tombol' => 'Simpan',
    'buka' => false,
])

@php
    $metode = old('metode_bayar', \App\Models\Penjualan::TUNAI);
    $uang = old('uang_diterima');
@endphp

<x-modal :id="$id" :judul="$judul" :buka="$buka" {{ $attributes->class('s-bayar') }}
    data-s-bayar data-total="{{ (int) $total }}">
    <div class="s-bayar__isi">
        <p class="s-bayar__total">
            <span>Total</span>
            <strong data-s-bayar-total>{{ \App\Support\Rupiah::tampil((int) $total) }}</strong>
        </p>

        <x-segmented label="Metode bayar" name="metode_bayar" :nilai="$metode" penuh :form="$form"
            :pilihan="\App\Models\Penjualan::METODE" :ikon="['tunai' => 'money', 'qris' => 'qr-code', 'transfer' => 'bank']"
            class="s-bayar__metode" />
        @error('metode_bayar')
            <p class="s-field__galat" role="alert"><i class="ph-duotone ph-warning" aria-hidden="true"></i><span>{{ $message }}</span></p>
        @enderror

        <div class="s-bayar__tunai" data-s-bayar-tunai @if ($metode !== 'tunai') hidden @endif>
            <x-field label="Uang diterima" name="uang_diterima" :value="$uang" inputmode="numeric" autocomplete="off"
                placeholder="Rp0" :form="$form" data-s-bayar-uang />
            <div class="s-bayar__cepat" role="group" aria-label="Uang diterima cepat" data-s-bayar-cepat></div>
            <p class="s-bayar__kembalian" aria-live="polite" data-s-bayar-kembalian></p>
        </div>

        <div data-s-bayar-nontunai @if ($metode === 'tunai') hidden @endif>
            <x-note ikon="qr-code">Cek uang sudah masuk sebelum menyimpan.</x-note>
        </div>
    </div>

    <x-slot:aksi>
        <x-button type="submit" :form="$form" penuh data-s-bayar-kirim>{{ $tombol }}</x-button>
        <x-button varian="text" data-bs-dismiss="modal">Kembali</x-button>
    </x-slot:aksi>
</x-modal>
