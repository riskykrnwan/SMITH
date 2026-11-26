<?php

namespace App\Models\Scopes;

use App\Support\TokoSaatIni;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Membatasi query ke toko yang sedang dilayani. Data toko lain tidak ditemukan (404).
 */
class TokoScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $tokoId = app(TokoSaatIni::class)->id();

        if ($tokoId !== null) {
            $builder->where($model->qualifyColumn('toko_id'), $tokoId);
        }
    }
}
