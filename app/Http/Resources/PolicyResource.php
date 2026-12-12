<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PolicyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'yasmina_id' => $this->yasmina_id,
            'status' => $this->status,
            'insurance_provider' => $this->insurance_provider,
            'price' => $this->price,
            'customer' => [
                'name' => $this->customer_name,
                'name_ar' => $this->customer_name_ar,
                'email' => $this->customer_email,
                'phone' => $this->customer_phone,
                'birthdate' => $this->customer_birthdate?->format('Y-m-d'),
                'nationality' => $this->customer_nationality,
                'national_id' => $this->customer_national_id,
            ],
            'property' => [
                'property_cost' => $this->property_cost,
                'contents_cost' => $this->contents_cost,
                'building_type' => $this->building_type,
                'building_age' => $this->building_age,
                'apartment_size' => $this->apartment_size,
                'address' => $this->address,
            ],
            'start_date' => $this->start_date?->format('Y-m-d'),
            'payment_url' => $this->payment_url,
            'policy_document_url' => $this->policy_document_url,
            'invoice_url' => $this->invoice_url,
            'agent' => $this->whenLoaded('agent', fn () => ['id' => $this->agent->id, 'name' => $this->agent->name]),
            'created_at' => $this->created_at,
        ];
    }
}
