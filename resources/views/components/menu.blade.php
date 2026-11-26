{{-- Daftar menu per grup. Dipakai di sidebar dan di laci; data dari App\Support\Menu. --}}
@props(['grup', 'laci' => false])

<div @class(['s-nav', 's-nav--laci' => $laci])>
    @foreach ($grup as $i => $g)
        @if ($g['judul'])
            <span @class(['s-nav__judul', 's-nav__judul--lanjut' => $i > 0])>{{ $g['judul'] }}</span>
        @endif
        @if ($i > 0)
            <span class="s-nav__pemisah" aria-hidden="true"></span>
        @endif
        @foreach ($g['item'] as $item)
            <x-nav-item :item="$item" />
        @endforeach
    @endforeach
</div>
