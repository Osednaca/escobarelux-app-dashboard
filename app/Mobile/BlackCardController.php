<?php

namespace App\Mobile;

use App\Membership\BlackCardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class BlackCardController
{
    public function __invoke(Request $request, BlackCardService $cards): JsonResponse
    {
        return MobileResponse::data($cards->forCustomer((int) $request->user()->customerId()));
    }
}
