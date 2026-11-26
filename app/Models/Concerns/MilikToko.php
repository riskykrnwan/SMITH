<?php

namespace App\Models\Concerns;

use App\Models\Scopes\TokoScope;
use App\Models\Toko;
use App\Support\TokoSaatIni;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Untuk setiap model yang punya kolom toko_id: global scope toko dan pengisian toko_id otomatis.
 */
trait MilikToko
{
    public static function bootMilikToko(): void
    {
        static::addGlobalScope(new TokoScope);

        static::creating(function ($model) {
            if (empty($model->toko_id) && ($tokoId = app(TokoSaatIni::class)->id())) {
                $model->toko_id = $tokoId;
            }
        });
    }

    public function toko(): BelongsTo
    {
        return $this->belongsTo(Toko::class, 'toko_id');
    }
}
