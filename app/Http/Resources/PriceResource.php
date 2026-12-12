<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PriceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this['id'],
            'name' => $this['name'],
            'name_ar' => $this['name_ar'] ?? null,
            'logo' => $this['logo'] ?? null,
            'benefits' => $this['benefits'] ?? [],
            'deductible_percentage' => $this['deductible_percentage'] ?? null,
            'minimum_deductible' => $this['minimum_deductible'] ?? null,
            'price' => $this['price'],
        ];
    }
}
