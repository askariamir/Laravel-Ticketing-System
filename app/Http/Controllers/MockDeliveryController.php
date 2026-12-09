<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class MockDeliveryController
{
    public function __invoke(): JsonResponse
    {
        return random_int(0, 1)
            ? response()->json(['message' => 'Ticket received.'])
            : response()->json(['message' => 'Temporary delivery failure.'], 500);
    }
}
