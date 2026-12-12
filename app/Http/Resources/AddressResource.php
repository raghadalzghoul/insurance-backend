<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AddressResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'building_number' => $this['building_number'] ?? null,
            'street_name' => $this['street_name'] ?? null,
            'district' => $this['district_name'] ?? null,
            'city' => $this['city_name'] ?? null,
            'zip_code' => $this['zip_code'] ?? null,
            'additional_number' => $this['additional_number'] ?? null,
            'unit_number' => $this['unit_number'] ?? null,
        ];
    }
}
