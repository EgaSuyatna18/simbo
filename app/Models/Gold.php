<?php

namespace App\Models;

use Database\Factories\GoldFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['price', 'weight', 'unit', 'merek', 'keterangan', 'tanggal_beli'])]
class Gold extends Model
{
    /** @use HasFactory<GoldFactory> */
    use HasFactory;

    protected $table = 'gold';

    public $timestamps = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'weight' => 'integer',
            'tanggal_beli' => 'datetime',
        ];
    }
}
