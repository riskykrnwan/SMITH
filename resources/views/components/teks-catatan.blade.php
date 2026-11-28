{{--
    Satu baris isi Catatan toko dari App\Support\IsiCatatan::bagian(): potongan biasa dan nama layar (tebal).
    Semua teks lewat {{ }}; nama tag hanya "b" atau "span" dari kode, bukan dari pengguna.
    Ditulis tanpa spasi di antara potongan supaya tanda baca menempel ("Barang masuk, salin").
--}}
@props(['bagian'])
@foreach ($bagian as $b)<{{ $b['tebal'] ? 'b' : 'span' }}>{{ $b['teks'] }}</{{ $b['tebal'] ? 'b' : 'span' }}>@endforeach
