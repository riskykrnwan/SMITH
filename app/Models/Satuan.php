<?php

namespace App\Models;

use App\Models\Concerns\MilikToko;
use Illuminate\Database\Eloquent\Model;

class Satuan extends Model
{
    use MilikToko;

    protected $table = 'satuan';

    protected $fillable = ['toko_id', 'nama', 'jenis'];
}
