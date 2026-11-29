{{-- Retur dan penyesuaian (docs/desain/layar/retur-penyesuaian.md). Khusus pemilik. --}}
@php
    $satuan = $terpilih?->satuanJual->nama;
@endphp

<x-app-shell judul="Retur dan penyesuaian">
    <div class="s-sesuai" data-s-sesuai>
        <x-page-head judul="Retur dan penyesuaian" subjudul="Untuk barang rusak, kedaluwarsa, dikembalikan, atau hasil hitung ulang." />

        @if ($disimpan)
            <x-note ikon="check-circle" role="status" class="s-sesuai__kabar">
                Penyesuaian disimpan ({{ $disimpan['perubahan'] }}). Stok {{ $disimpan['barang'] }} sekarang {{ $disimpan['stok'] }}.
                <a href="{{ $disimpan['riwayat'] }}" class="s-sesuai__tautan">Lihat riwayat</a>
            </x-note>
        @endif

        <div class="s-sesuai__isi">
            <section class="s-kartu s-sesuai__form" aria-labelledby="judul-catat-penyesuaian">
                <h2 id="judul-catat-penyesuaian" class="s-kartu__judul">Catat penyesuaian</h2>

                <form method="POST" action="{{ route('penyesuaian.simpan') }}" novalidate class="s-sesuai__kolom" data-s-sesuai-form>
                    @csrf
                    <x-segmented label="Jenis penyesuaian" name="jenis" tumpuk-hp :pilihan="\App\Http\Requests\SimpanPenyesuaianRequest::JENIS"
                        :nilai="$jenis" class="s-sesuai__jenis" />
                    @error('jenis')
                        <p class="s-field__galat" role="alert"><i class="ph-duotone ph-warning" aria-hidden="true"></i><span>{{ $message }}</span></p>
                    @enderror

                    <div class="s-sesuai__dua">
                        <x-combobox label="Barang" name="barang_id" :opsi="$opsiBarang" :value="$terpilih?->id" placeholder="Cari barang"
                            kosong-tanpa-opsi="Belum ada barang. Tambahkan dulu di Data barang." />
                        <x-field :label="$labelJumlah[$jenis].($satuan ? ' ('.$satuan.')' : '')" name="jumlah" angka inputmode="decimal"
                            autocomplete="off" maxlength="14" aria-required="true" data-s-sesuai-jumlah />
                    </div>

                    <x-field label="Keterangan" name="keterangan" tipe="textarea" maxlength="255" :placeholder="$contohKeterangan[$jenis]"
                        data-s-sesuai-keterangan />

                    <x-note tebal aria-live="polite" data-s-sesuai-pratinjau>
                        <span data-s-sesuai-pratinjau-teks>Pilih barang dan isi jumlahnya untuk melihat perubahan stok.</span>
                    </x-note>

                    <div>
                        <x-button type="submit" data-teks-memuat="Menyimpan…">Simpan penyesuaian</x-button>
                    </div>
                </form>
            </section>

            <section class="s-kartu s-sesuai__terakhir" aria-labelledby="judul-terakhir-dicatat">
                <h2 id="judul-terakhir-dicatat" class="s-kartu__judul">Terakhir dicatat</h2>
                @if ($terakhir->isEmpty())
                    <p class="s-sesuai__kosong">Belum ada penyesuaian. Yang Anda simpan muncul di sini dan di Riwayat barang.</p>
                @else
                    <ul class="s-sesuai__daftar">
                        @foreach ($terakhir as $t)
                            <li class="s-sesuai__baris">
                                <span class="s-sesuai__teks">
                                    @if ($t['riwayat'])
                                        <a href="{{ $t['riwayat'] }}" class="s-sesuai__judul">{{ $t['judul'] }}</a>
                                    @else
                                        <b class="s-sesuai__judul">{{ $t['judul'] }}</b>
                                    @endif
                                    <span>{{ $t['keterangan'] }}</span>
                                </span>
                                <x-badge :titik="false" :varian="$t['turun'] ? 'bad' : ($t['naik'] ? 'ok' : 'netral')" class="s-sesuai__pil">{{ $t['perubahan'] }}</x-badge>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        <script type="application/json" data-s-sesuai-data>@json($dataPratinjau)</script>
    </div>
</x-app-shell>
