<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TitikPeriode extends Model
{
    protected $table = 'titik_periode';

    public $timestamps = false;

    protected $fillable = ['mulai', 'selesai'];

    protected $casts = ['mulai' => 'datetime', 'selesai' => 'datetime'];
}
