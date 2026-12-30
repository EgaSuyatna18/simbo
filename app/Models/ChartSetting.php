<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChartSetting extends Model
{
    protected $table = 'chart_settings';

    protected $fillable = [
        'key',
        'source',
        'merek',
        'gram',
        'price_per_gram',
        'enabled',
    ];

    protected function casts(): array
    {
        return [
            'gram' => 'float',
            'price_per_gram' => 'integer',
            'enabled' => 'boolean',
        ];
    }
}
