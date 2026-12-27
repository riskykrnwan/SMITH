{{--
    Badge status WarungKita. Varian: ok, warn, bad, netral.
    Contoh:
        <x-badge varian="warn">Menipis</x-badge>
        <x-badge varian="ok" :titik="false">+6%</x-badge>
--}}
@props([
    'varian' => 'netral',
    'titik' => true,
])

@php
    $varian = in_array($varian, ['ok', 'warn', 'bad', 'netral'], true) ? $varian : 'netral';
@endphp

<span {{ $attributes->class(['s-badge', 's-badge--'.$varian, 's-badge--polos' => ! $titik]) }}>{{ $slot }}</span>
