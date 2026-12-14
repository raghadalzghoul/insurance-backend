<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadPolicyDocumentRequest extends FormRequest
{
    // Same rule as opening the policy: the agent who owns it, or a manager.
    public function authorize(): bool
    {
        return $this->user()->can('view', $this->route('policy'));
    }

    public function rules(): array
    {
        return [
            // mimes checks the real file content, not only the extension. max is in KB (5 MB).
            'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'document.mimes' => 'The file must be a PDF, JPG or PNG.',
            'document.max' => 'The file must not be bigger than 5 MB.',
        ];
    }
}
