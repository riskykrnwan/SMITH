<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Isi sementara untuk rute aplikasi sampai layarnya dibangun (tahap 3 dan seterusnya).
 * Judul diambil dari ->defaults('judul', ...) di routes/web.php.
 */
class HalamanSementaraController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $judul = (string) $request->route('judul');

        return response($judul.' (halaman sementara)', 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
