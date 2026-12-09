{{--
    Detail kiriman masuk (docs/desain/layar/kiriman-masuk.md). Pemilik dan pekerja.
    Berstatus Dikirim: jumlah diterima per barang (0 sampai jumlah dikirim), koreksi harga (hanya pemilik), Terima atau
    Tolak (alasan wajib). Sudah diproses: hanya baca, dengan siapa yang memproses dan nota barang masuk (pemilik).
    Pekerja tidak menerima harga: $baris pekerja tidak punya kunci harga dan $total null.
--}}
@php
    $kolom = array_values(array_filter([
        'Barang',
        ['label' => 'Dikirim', 'kanan' => true],
        ['label' => 'Diterima', 'kanan' => true],
        $pemilik ? ['label' => 'Harga beli', 'kanan' => true] : null,
        $pemilik ? ['label' => 'Subtotal', 'kanan' => true] : null,
    ]));
@endphp

<x-app-shell :judul="$kiriman->judul()">
    <div class="s-riwayat s-kirim-detail">
        <x-page-head :judul="$kiriman->judul()" :subjudul="'Dari '.$kiriman->pemasok->nama.', dikirim '.$kiriman->teksTanggal().'.'"
            :kembali="['url' => route('kiriman-masuk.index', $kiriman->terbuka() ? [] : ['status' => 'selesai']), 'label' => 'Kiriman masuk']" />

        @if (session('kiriman_kabar'))
            <x-toast>{{ session('kiriman_kabar') }}</x-toast>
        @endif
        @if (session('kiriman_galat'))
            <x-note bahaya ikon="warning" role="alert">{{ session('kiriman_galat') }}</x-note>
        @endif

        <section class="s-kartu s-riwayat__ringkas" aria-label="Ringkasan kiriman">
            <div class="s-riwayat__barang">
                <span class="s-riwayat__nama">
                    <strong class="s-kiriman__status">{{ $kiriman->pemasok->nama }} <x-badge :varian="$kiriman->varian()">{{ $kiriman->label() }}</x-badge></strong>
                    <span>{{ $kiriman->catatan ? 'Catatan pemasok: '.$kiriman->catatan : 'Tanpa catatan dari pemasok' }}</span>
                    @if ($diproses)
                        <span>{{ $diproses }}</span>
                    @endif
                </span>
            </div>
            @if ($pemilik)
                <p class="s-riwayat__angka">
                    <span>Total</span>
                    <strong>{{ $total }}</strong>
                </p>
            @endif
        </section>

        @if ($kiriman->terbuka())
            <form method="POST" action="{{ route('kiriman-masuk.terima', $kiriman) }}" class="s-kirim__isi" id="form-terima-kiriman" novalidate>
                @csrf
                <section class="s-kartu s-kirim__barang" aria-labelledby="judul-periksa">
                    <div class="s-kirim__kepala">
                        <h2 id="judul-periksa" class="s-masuk__judul">Periksa barang</h2>
                        <p class="s-kartu__catatan">
                            Ubah jumlah diterima bila ada yang kurang atau rusak. Tulis 0 untuk barang yang tidak datang.
                            @if ($pemilik) Harga bisa dikoreksi; harga dari pemasok tetap tercatat. @endif
                        </p>
                    </div>

                    @if ($errors->any())
                        <p class="s-field__galat" role="alert"><i class="ph-duotone ph-warning" aria-hidden="true"></i><span>{{ $errors->first() }}</span></p>
                    @endif

                    <ul class="s-kirim__daftar">
                        @foreach ($baris as $b)
                            <li class="s-kirim__baris">
                                <div class="s-kirim__info">
                                    <span class="s-ubin-barang">
                                        @if ($b['gambar'])
                                            <img src="{{ $b['gambar'] }}" alt="" width="28" height="28" loading="lazy" decoding="async">
                                        @else
                                            <i class="ph-duotone ph-package" aria-hidden="true"></i>
                                        @endif
                                    </span>
                                    <span class="s-kirim__teks">
                                        <span class="s-kirim__nama"><b>{{ $b['nama'] }}</b></span>
                                        <span>Dikirim {{ $b['dikirim'] }}, setara {{ $b['setara'] }}</span>
                                        @if ($pemilik)
                                            <span>Harga dari pemasok {{ $b['harga'] }}</span>
                                        @endif
                                    </span>
                                </div>
                                <div class="s-kirim__kolom">
                                    <x-field label="Diterima" name="diterima[{{ $b['id'] }}]" :value="$b['jumlah']" angka inputmode="decimal"
                                        autocomplete="off" :akhiran="$b['satuan']" aria-label="Jumlah {{ $b['nama'] }} diterima, dalam {{ $b['satuan'] }}" />
                                    @if ($pemilik)
                                        <x-field label="Harga per {{ $b['satuan'] }}" name="harga[{{ $b['id'] }}]" :value="$b['harga_pemasok']" angka
                                            inputmode="numeric" autocomplete="off" aria-label="Harga {{ $b['nama'] }} per {{ $b['satuan'] }}" />
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>

                <div class="s-kirim__aksi">
                    <x-button type="submit" ikon="check" gaya-ikon="bold" data-teks-memuat="Menerima…">Terima</x-button>
                    <x-button varian="bahaya" data-bs-toggle="modal" data-bs-target="#dialog-tolak-kiriman">Tolak</x-button>
                </div>
            </form>

            <x-modal id="dialog-tolak-kiriman" judul="Tolak {{ Str::lcfirst($kiriman->judul()) }}?" :buka="$errors->has('alasan')">
                <p>Stok tidak berubah. Pemasok dikabari beserta alasannya.</p>
                <form method="POST" action="{{ route('kiriman-masuk.tolak', $kiriman) }}" id="form-tolak-kiriman" class="s-pesanan-batal" novalidate>
                    @csrf
                    <x-field label="Alasan" name="alasan" maxlength="255" required autocomplete="off" />
                </form>
                <x-slot:aksi>
                    <x-button type="submit" form="form-tolak-kiriman" varian="bahaya" penuh data-teks-memuat="Menolak…">Tolak kiriman</x-button>
                    <x-button varian="text" data-bs-dismiss="modal">Kembali</x-button>
                </x-slot:aksi>
            </x-modal>
        @else
            @if ($kiriman->status === \App\Models\Kiriman::DITOLAK)
                <x-note bahaya ikon="x-circle">Ditolak, stok tidak berubah. Alasan: {{ $kiriman->alasan_tolak }}</x-note>
            @elseif ($kiriman->status === \App\Models\Kiriman::DIBATALKAN)
                <x-note netral ikon="x-circle">Dibatalkan pemasok. Stok tidak berubah.</x-note>
            @else
                <x-note ikon="check-circle">
                    Stok sudah bertambah sesuai jumlah yang diterima.
                    @if ($nota)
                        <a href="{{ $nota }}">Lihat nota barang masuk</a>
                    @endif
                </x-note>
            @endif

            <section class="s-kartu s-riwayat__daftar" aria-labelledby="judul-isi-kiriman">
                <h2 id="judul-isi-kiriman" class="s-riwayat__judul">Barang di kiriman</h2>
                <x-tabel judul="Isi kiriman" :kolom="$kolom" class="s-riwayat__tabel">
                    @foreach ($baris as $b)
                        <tr>
                            <td class="s-riwayat__kejadian">{{ $b['nama'] }}</td>
                            <td class="s-tabel__angka">{{ $b['dikirim'] }}</td>
                            <td class="s-tabel__angka">{{ $b['diterima'] ?? '-' }}</td>
                            @if ($pemilik)
                                <td class="s-tabel__angka">
                                    {{ $b['harga'] }}
                                    @if ($b['koreksi'])<span class="s-kiriman__koreksi">{{ $b['koreksi'] }}</span>@endif
                                </td>
                                <td class="s-tabel__angka s-tabel__tebal">{{ $kiriman->diterima() ? $b['subtotal'] : '-' }}</td>
                            @endif
                        </tr>
                    @endforeach

                    <x-slot:hp>
                        @foreach ($baris as $b)
                            <x-tabel.baris-hp :nama="$b['nama']"
                                :detail="'Dikirim '.$b['dikirim'].($b['diterima'] ? ', diterima '.$b['diterima'] : '').($pemilik ? ', '.$b['harga'].($b['koreksi'] ? '. '.$b['koreksi'] : '') : '')"
                                :nilai="$pemilik && $kiriman->diterima() ? $b['subtotal'] : null" />
                        @endforeach
                    </x-slot:hp>
                </x-tabel>
            </section>
        @endif
    </div>
</x-app-shell>
