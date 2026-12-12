<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Policy;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class ReportController extends Controller
{
    public function index()
    {
        Gate::authorize('view-report');

        $agents = User::query()
            ->where('role', 'agent')
            ->withCount([
                'policies',
                'policies as paid_policies_count' => fn ($q) => $q->where('status', Policy::STATUS_PAID),
            ])
            ->withSum(['policies as paid_total' => fn ($q) => $q->where('status', Policy::STATUS_PAID)], 'price')
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $agents->map(fn ($agent) => [
                'agent_id' => $agent->id,
                'agent_name' => $agent->name,
                'policies_count' => $agent->policies_count,
                'paid_policies_count' => $agent->paid_policies_count,
                'paid_total' => round((float) $agent->paid_total, 2),
            ]),
        ]);
    }
}
