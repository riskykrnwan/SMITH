<?php

/*
| Pengaturan khusus WarungKita. Nama env lama (SMITH_WHATSAPP_TIM, SMITH_TAMPIL_PAKET, SMITH_DEMO_PASSWORD, dari
| sebelum ganti nama) masih dibaca sebagai cadangan, supaya .env yang belum diperbarui tetap jalan.
*/
return [
    /*
    | Nomor WhatsApp tim WarungKita untuk "Minta dibantu" di Panduan awal dan "Tanya lewat WhatsApp" di halaman depan
    | (database.md: hanya tautan WhatsApp, tanpa tabel). Angka saja, awalan 62, mis. 6281234567890.
    | Kosong = tombolnya tidak tampil dan diganti keterangan; nomor tidak dikarang di repositori.
    */
    'whatsapp_tim' => env('WARUNGKITA_WHATSAPP_TIM', env('SMITH_WHATSAPP_TIM')),

    /*
    | Kartu "Masa uji coba" di sidebar pemilik (tahap 10). Disembunyikan sampai fitur langganan dibuat;
    | kolom toko.paket tetap ada dan tetap diisi. true = kartu tampil lagi untuk toko berpaket uji coba.
    */
    'tampil_paket' => (bool) env('WARUNGKITA_TAMPIL_PAKET', env('SMITH_TAMPIL_PAKET', false)),

    /*
    | Kata sandi semua akun data contoh (DataContohSeeder). Paling sedikit 12 karakter. Wajib di luar lingkungan
    | local dan testing: bila kosong atau terlalu pendek, seeder berhenti sebelum membuat data apa pun. Di local dan
    | testing boleh kosong; seeder lalu memakai kata sandi contoh bawaan (docs/demo.md).
    */
    'demo_password' => env('WARUNGKITA_DEMO_PASSWORD', env('SMITH_DEMO_PASSWORD')),
];
