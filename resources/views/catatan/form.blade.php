{{--
    Tulis dan Ubah catatan (catatan-toko.md, screenshot baru/CatatanTulisLaptop.png). Khusus pemilik.
    Hapus catatan ada di form Ubah dengan dialog konfirmasi (pola yang sama dengan Hapus barang).
--}}
@php
    $ubah = $catatan !== null;
@endphp

<x-app-shell :judul="$ubah ? 'Ubah catatan' : 'Tulis catatan'">
    <div class="s-catatan-form">
        <x-page-head :judul="$ubah ? 'Ubah catatan' : 'Tulis catatan'" subjudul="Catatan langsung bisa dibaca semua pekerja toko ini."
            :kembali="['url' => $ubah ? route('catatan.show', $catatan) : route('catatan.index'), 'label' => 'Catatan toko']" />

        <form method="POST" action="{{ $ubah ? route('catatan.update', $catatan) : route('catatan.store') }}" novalidate>
            @csrf
            @if ($ubah) @method('PUT') @endif

            <x-card besar class="s-catatan-form__kartu">
                <div class="s-field">
                    <span class="s-field__label">Jenis</span>
                    <x-segmented label="Jenis catatan" name="jenis" :nilai="$nilai['jenis']"
                        :pilihan="['sop' => 'SOP (langkah kerja)', 'faq' => 'Tanya jawab']" />
                    @error('jenis')
                        <p class="s-field__galat"><i class="ph-duotone ph-warning" aria-hidden="true"></i><span>{{ $message }}</span></p>
                    @enderror
                </div>

                <div class="s-catatan-form__dua">
                    <x-combobox label="Kategori" name="kategori" :opsi="$opsiKategori" :value="$nilai['kategori']" tambah="kategori"
                        format="kalimat" placeholder="Pilih atau ketik kategori" keterangan="Pilih atau ketik kategori baru."
                        keterangan-tambah="Kategori baru tersimpan untuk catatan toko ini." />
                    <x-field label="Terkait layar" name="terkait_layar" tipe="select" opsional="(boleh kosong)"
                        :pilihan="['' => 'Tidak ada'] + $opsiLayar" :value="$nilai['terkait_layar']"
                        keterangan="Tautan ke layar itu tampil di bawah catatan." />
                </div>

                <x-field label="Judul" name="judul" :value="$nilai['judul']" maxlength="160" autocomplete="off" aria-required="true" />
                <x-field label="Isi" name="isi" tipe="textarea" :value="$nilai['isi']" rows="7" maxlength="10000" class="s-catatan-form__isi"
                    keterangan="Tulis satu langkah per baris. Pekerja membaca catatan ini dari HP." aria-required="true" />

                <div class="s-catatan-form__aksi">
                    @if ($ubah)
                        <x-button varian="bahaya" ikon="trash" data-bs-toggle="modal" data-bs-target="#dialog-hapus-catatan"
                            class="s-catatan-form__hapus">Hapus catatan</x-button>
                    @endif
                    <x-button varian="secondary" :href="$ubah ? route('catatan.show', $catatan) : route('catatan.index')">Batal</x-button>
                    <x-button type="submit">Simpan catatan</x-button>
                </div>
            </x-card>
        </form>
    </div>

    @if ($ubah)
        <x-modal id="dialog-hapus-catatan" judul="Hapus catatan ini?">
            "{{ $catatan->judul }}" tidak bisa dibaca lagi oleh pekerja. Catatan yang dihapus tidak bisa dikembalikan.
            <x-slot:aksi>
                <form method="POST" action="{{ route('catatan.destroy', $catatan) }}" class="w-100">
                    @csrf
                    @method('DELETE')
                    <x-button type="submit" varian="bahaya" penuh>Hapus catatan</x-button>
                </form>
                <x-button varian="text" data-bs-dismiss="modal">Kembali</x-button>
            </x-slot:aksi>
        </x-modal>
    @endif
</x-app-shell>
