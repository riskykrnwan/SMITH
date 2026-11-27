{{--
    Tabel: header abu bersudut bulat, baris bergaris bawah, angka rata kanan.
    Di HP tabel diganti daftar baris bila slot "hp" diisi (pakai x-tabel.baris-hp). Tanpa slot "hp",
    tabel tetap tampil di HP dan bisa digulir mendatar.

    kolom: daftar judul kolom. Tiap item berupa teks, atau ['label' => ..., 'kanan' => true, 'tersembunyi' => true].
    "tersembunyi" untuk kolom aksi: judulnya hanya dibaca pembaca layar.
    Kelas sel: s-tabel__angka (rata kanan), s-tabel__tebal, s-tabel__redup, s-tabel__aksi (kolom aksi).

    Contoh:
        <x-tabel judul="Sisa stok semua barang" :kolom="['Barang', ['label' => 'Sisa', 'kanan' => true], ['label' => 'Aksi', 'tersembunyi' => true]]">
            @foreach ($barang as $b)
                <tr><td>...</td><td class="s-tabel__angka s-tabel__tebal">3 karton</td><td class="s-tabel__aksi">...</td></tr>
            @endforeach
            <x-slot:hp>
                @foreach ($barang as $b)
                    <x-tabel.baris-hp :gambar="..." :nama="$b->nama" detail="36 botol, batas 5 karton" nilai="3 karton" :href="...">
                        <x-badge varian="warn">Menipis</x-badge>
                    </x-tabel.baris-hp>
                @endforeach
            </x-slot:hp>
        </x-tabel>
--}}
@props(['kolom' => [], 'judul' => null, 'hp' => null])

@php
    $punyaHp = $hp && $hp->isNotEmpty();
@endphp

<div {{ $attributes->class(['s-tabel', 's-tabel--punya-hp' => $punyaHp]) }}>
    <div class="s-tabel__gulir">
        <table class="s-tabel__tabel">
            @if ($judul)
                <caption class="visually-hidden">{{ $judul }}</caption>
            @endif
            <thead>
                <tr>
                    @foreach ($kolom as $k)
                        @php $k = is_array($k) ? $k : ['label' => $k]; @endphp
                        <th scope="col" @class(['s-tabel__angka' => $k['kanan'] ?? false])>
                            @if ($k['tersembunyi'] ?? false)
                                <span class="visually-hidden">{{ $k['label'] }}</span>
                            @else
                                {{ $k['label'] }}
                            @endif
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                {{ $slot }}
            </tbody>
        </table>
    </div>

    @if ($punyaHp)
        <ul class="s-tabel__hp" @if ($judul) aria-label="{{ $judul }}" @endif>
            {{ $hp }}
        </ul>
    @endif
</div>
