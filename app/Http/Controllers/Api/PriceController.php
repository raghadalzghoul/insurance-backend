<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PriceRequest;
use App\Http\Resources\PriceResource;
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
            ->values();                                           //Reindexing للـ Collection.

        return PriceResource::collection($insurers);
    }
}
