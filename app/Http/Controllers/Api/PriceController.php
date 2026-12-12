<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PriceRequest;
use App\Services\YasminaService;

class PriceController extends Controller
{
    public function index(PriceRequest $request, YasminaService $yasmina)
    {
        $prices = $yasmina->getPrices(
            $request->float('property_cost') ?: null,
            $request->float('contents_cost') ?: null,
        );

        $insurers = collect($prices)
            ->map(fn ($offer, $id) => ['id' => $id] + $offer)
            ->sortBy('price')
            ->values();

        return response()->json(['data' => $insurers]);
    }
}
