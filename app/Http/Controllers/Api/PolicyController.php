<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IssuePolicyRequest;
use App\Http\Resources\PolicyResource;
use App\Models\Policy;
use App\Services\YasminaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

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

    public function index(Request $request)
    {
        $user = $request->user();

        $policies = Policy::query()
            ->with('agent')
            ->when(! $user->isManager(), fn ($q) => $q->where('user_id', $user->id))
            ->when($user->isManager() && $request->filled('agent_id'),
                fn ($q) => $q->where('user_id', $request->integer('agent_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('yasmina_policy_id'), fn ($q) => $q->where('yasmina_id', $request->input('yasmina_policy_id')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->input('search');
                $q->where(fn ($q) => $q->where('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_national_id', $search));
            })
            ->latest()
            ->paginate($request->integer('per_page', 10));

        return PolicyResource::collection($policies);
    }

    public function show(Policy $policy)
    {
        Gate::authorize('view', $policy);

        return new PolicyResource($policy->load('agent'));
    }

    public function refresh(Policy $policy, YasminaService $yasmina)
    {
        Gate::authorize('view', $policy);

        $fresh = $yasmina->getPolicy($policy->yasmina_id);

        $policy->update([
            'status' => Policy::statusFromYasmina((int) $fresh['status']),
            'price' => $fresh['price'] ?? $policy->price,
            'payment_url' => $fresh['payment_link'] ?? $policy->payment_url,
            'policy_document_url' => $fresh['policy_url'] ?? $policy->policy_document_url,
            'invoice_url' => $fresh['invoice_url'] ?? $policy->invoice_url,
        ]);

        return new PolicyResource($policy->load('agent'));
    }
}
