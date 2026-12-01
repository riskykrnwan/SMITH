<?php

namespace App\Http\Controllers;

use App\Http\Requests\CariRequest;
use App\Services\CariService;
use Illuminate\Http\JsonResponse;

/** Pencarian di header (resources/js/cari.js). Pemilik dan pekerja; batas per peran ada di CariService. */
class CariController extends Controller
{
    public function __invoke(CariRequest $request, CariService $layanan): JsonResponse
    {
        return response()
            ->json(['kelompok' => $layanan->cari($request->user(), $request->kata())])
            ->header('Cache-Control', 'no-store');
    }
}
