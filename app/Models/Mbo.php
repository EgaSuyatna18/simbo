<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mbo extends Model
{
    protected $table = 'mbo';

    public $timestamps = false;

    protected $fillable = ['tanggal', 'lokasi', 'keterangan', 'nilai'];

    protected $casts = [
        'nilai' => 'integer',
    ];
}
