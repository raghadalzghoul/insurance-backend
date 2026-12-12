<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'property_cost' => ['nullable', 'numeric', 'min:1', 'required_without:contents_cost'],
            'contents_cost' => ['nullable', 'numeric', 'min:1', 'required_without:property_cost'],
        ];
    }
}
