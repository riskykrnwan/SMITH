<?php

/*
| Pengaturan khusus SMITH.
*/
return [
    /*
    | Nomor WhatsApp tim SMITH untuk "Minta dibantu" di Panduan awal dan "Tanya lewat WhatsApp" di halaman depan
    | (database.md: hanya tautan WhatsApp, tanpa tabel). Angka saja, awalan 62, mis. 6281234567890.
    | Kosong = tombolnya tidak tampil dan diganti keterangan; nomor tidak dikarang di repositori.
    */
    'whatsapp_tim' => env('SMITH_WHATSAPP_TIM'),
];
