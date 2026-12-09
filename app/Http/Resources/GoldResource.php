<?php

namespace App\Http\Resources;

use App\Models\Gold;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Gold
 */
class GoldResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'price' => $this->price,
            'weight' => $this->weight,
            'unit' => $this->unit,
            'merek' => $this->merek,
            'keterangan' => $this->keterangan,
            // Waktu apa adanya (tanpa zona), sama dengan yang diinput di form
            'tanggal_beli' => $this->tanggal_beli?->format('Y-m-d\TH:i:s'),
        ];
    }
}
