<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IssuePolicyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'insurance_provider' => ['required', 'in:medgulf,walaa,takaful_alrajhi'],
            'property_cost' => ['nullable', 'numeric', 'min:1', 'required_without:contents_cost'],
            'contents_cost' => ['nullable', 'numeric', 'min:1', 'required_without:property_cost'],

            'personal_details.name' => ['required', 'string', 'max:255', 'not_regex:/\p{Arabic}/u'],
            'personal_details.name_ar' => ['required', 'string', 'max:255', 'regex:/\p{Arabic}/u'],
            'personal_details.email' => ['required', 'email'],
            'personal_details.phone_number' => ['required', 'regex:/^\+9665\d{8}$/'],
            'personal_details.birthdate' => ['required', 'date_format:Y-m-d', 'before:-18 years'],
            'personal_details.nationality' => ['required', 'string', 'size:2'],
            'personal_details.nationality_id' => ['required', 'string', 'max:20'],
            'personal_details.gender' => ['required', 'in:M,F'],

            'building_details.building_age' => ['required', 'integer', 'min:0'],
            'building_details.building_type' => ['required', 'in:villa,apartment,private_accommodation'],
            'building_details.apartment_size' => ['required', 'integer', 'min:1'],

            'address.street_name' => ['required', 'string'],
            'address.building_number' => ['required', 'string'],
            'address.district_name' => ['required', 'string'],
            'address.city_name' => ['required', 'string'],
            'address.additional_number' => ['required', 'string'],
            'address.zip_code' => ['required', 'string'],
            'address.unit_number' => ['required', 'string'],

            'iban' => ['required', 'regex:/^SA\d{4}[A-Z0-9]{18}$/'],
            'start_date' => ['required', 'date_format:Y-m-d', 'after:today'],
            'has_agreed_to_terms_and_conditions' => ['required', 'accepted'],
        ];
    }
}
