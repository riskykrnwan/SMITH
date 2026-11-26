{{-- Kartu: latar putih, radius 20px, padding 20px (besar 24px), tanpa tepi dan bayangan. --}}
@props(['besar' => false])

<div {{ $attributes->class(['s-kartu', 's-kartu--besar' => $besar]) }}>
    {{ $slot }}
</div>
