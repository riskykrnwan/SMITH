{{-- Langkah 1: Kenalkan toko Anda. Aturan sama dengan profil toko di Pengaturan, ditambah jenis toko. --}}
@php
    $jenis = old('jenis', $nilai['jenis']);
    $galatJam = $errors->first('jam_buka') ?: $errors->first('jam_tutup');
@endphp

<form id="form-panduan" method="POST" action="{{ route('panduan.toko') }}" class="s-panduan__form" novalidate>
    @csrf
    <x-field label="Nama toko" name="nama" :value="$nilai['nama']" maxlength="120" autocomplete="organization" aria-required="true" />

    <fieldset class="s-field s-panduan-jenis">
        <legend class="s-field__label">Jenis toko</legend>
        <div class="s-panduan-jenis__pilihan">
            @foreach ($pilihanJenis as $p)
                <label class="s-panduan-jenis__item">
                    <input type="radio" name="jenis" value="{{ $p }}" @checked($jenis === $p)>
                    <span>{{ $p }}</span>
                </label>
            @endforeach
            <label class="s-panduan-jenis__item s-panduan-jenis__item--lain">
                <input type="radio" name="jenis" value="lain" @checked($jenis === 'lain') data-s-panduan-jenis-lain>
                <span><i class="ph-bold ph-plus" aria-hidden="true"></i>Jenis lain</span>
            </label>
        </div>
        @error('jenis')
            <p class="s-field__galat"><i class="ph-duotone ph-warning" aria-hidden="true"></i><span>{{ $message }}</span></p>
        @enderror
    </fieldset>

    {{-- Tampil saat "Jenis lain" dipilih (CSS :has, tanpa skrip). --}}
    <x-field label="Ketik jenis toko Anda" name="jenis_lain" :value="$nilai['jenis_lain']" maxlength="60" autocomplete="off"
        placeholder="contoh: toko bangunan kecil" class="s-panduan-jenis__lain" />

    <x-field label="Lokasi" name="lokasi" :value="$nilai['lokasi']" maxlength="255" autocomplete="street-address"
        placeholder="contoh: Pasar Sentral, Blok B no. 12" />

    <div class="s-field">
        <span class="s-field__label" id="label-jam-buka">Jam buka</span>
        <div class="s-panduan-jam" role="group" aria-labelledby="label-jam-buka">
            <input type="text" name="jam_buka" value="{{ old('jam_buka', $nilai['jam_buka']) }}" aria-label="Jam buka" inputmode="decimal"
                maxlength="5" autocomplete="off" @class(['s-isian', 's-panduan-jam__isian']) aria-describedby="ket-jam-buka"
                @if ($errors->has('jam_buka')) aria-invalid="true" @endif>
            <span class="s-panduan-jam__sampai">sampai</span>
            <input type="text" name="jam_tutup" value="{{ old('jam_tutup', $nilai['jam_tutup']) }}" aria-label="Jam tutup" inputmode="decimal"
                maxlength="5" autocomplete="off" @class(['s-isian', 's-panduan-jam__isian']) aria-describedby="ket-jam-buka"
                @if ($errors->has('jam_tutup')) aria-invalid="true" @endif>
        </div>
        <p id="ket-jam-buka" class="s-field__ket">Dipakai untuk menentukan kapan rekap harian ditutup.</p>
        @if ($galatJam)
            <p class="s-field__galat"><i class="ph-duotone ph-warning" aria-hidden="true"></i><span>{{ $galatJam }}</span></p>
        @endif
    </div>
</form>
