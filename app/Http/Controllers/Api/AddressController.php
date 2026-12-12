<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AddressResource;
use App\Services\YasminaService;

class AddressController extends Controller
{
    public function show(string $shortAddress, YasminaService $yasmina)
    {
        $address = $yasmina->lookupAddress(strtoupper($shortAddress));

        if ($address === null) {
            return response()->json([
                'message' => 'Short address not found. Please enter the address manually.',
            ], 404);
        }

        return new AddressResource($address);
    }
}
