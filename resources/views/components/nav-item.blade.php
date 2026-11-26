{{--
    Satu item menu. Di rel (tablet, laptop diciutkan) hanya ikon yang tampil; nama tetap ada di aria-label dan title.
--}}
@props(['item'])

<a href="{{ $item['url'] }}"
   @class(['s-nav__item', 'is-aktif' => $item['aktif']])
   @if ($item['aktif']) aria-current="page" @endif
   aria-label="{{ $item['aria'] }}" title="{{ $item['label'] }}">
    <span class="s-nav__penanda" aria-hidden="true"></span>
    <i class="ph-duotone ph-{{ $item['ikon'] }} s-nav__ikon" aria-hidden="true"></i>
    <span class="s-nav__label">{{ $item['label'] }}</span>
    @if ($item['lencana'])
        <span class="s-lencana s-nav__lencana" aria-hidden="true">{{ $item['lencana'] }}</span>
    @endif
</a>
