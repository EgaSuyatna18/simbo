<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Overtime extends Model
{
    protected $table = 'overtime';

    public $timestamps = false;

    protected $fillable = ['tanggal', 'keterangan', 'ijin', 'hari_libur', 'jam_mulai', 'jam_selesai'];

    protected $casts = [
        'ijin' => 'boolean',
        'hari_libur' => 'boolean',
    ];
}
