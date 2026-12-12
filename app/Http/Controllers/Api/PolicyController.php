<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IssuePolicyRequest;
use App\Http\Resources\PolicyResource;
use App\Models\Policy;
use App\Services\YasminaService;

class PolicyController extends Controller
{
    public function store(IssuePolicyRequest $request, YasminaService $yasmina)
    {
        $data = $request->validated();

        $issued = $yasmina->issuePolicy($data + [
            'redirect_url' => config('services.yasmina.redirect_url'),
        ]);

        $policy = $request->user()->policies()->create([
            'yasmina_id' => $issued['id'],
            'insurance_provider' => $data['insurance_provider'],
            'price' => $issued['price'] ?? null,
            'status' => Policy::statusFromYasmina((int) $issued['status']),
            'customer_name' => $data['personal_details']['name'],
            'customer_name_ar' => $data['personal_details']['name_ar'],
            'customer_email' => $data['personal_details']['email'],
            'customer_phone' => $data['personal_details']['phone_number'],
            'customer_birthdate' => $data['personal_details']['birthdate'],
            'customer_nationality' => $data['personal_details']['nationality'],
            'customer_national_id' => $data['personal_details']['nationality_id'],
            'property_cost' => $data['property_cost'] ?? null,
            'contents_cost' => $data['contents_cost'] ?? null,
            'building_type' => $data['building_details']['building_type'],
            'building_age' => $data['building_details']['building_age'],
            'apartment_size' => $data['building_details']['apartment_size'],
            'address' => $data['address'],
            'start_date' => $data['start_date'],
            'payment_url' => $issued['payment_link'] ?? null,
            'policy_document_url' => $issued['policy_url'] ?? null,
            'invoice_url' => $issued['invoice_url'] ?? null,
        ]);

        return (new PolicyResource($policy))->response()->setStatusCode(201);
    }
}
