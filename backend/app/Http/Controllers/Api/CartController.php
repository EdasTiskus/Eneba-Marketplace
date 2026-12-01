<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CartQuoteRequest;
use App\Services\Cart\CartQuoter;
use Illuminate\Http\JsonResponse;

class CartController extends Controller
{
    /** Current prices and stock for a browser-side cart. */
    public function quote(CartQuoteRequest $request, CartQuoter $quoter): JsonResponse
    {
        return response()->json(['data' => $quoter->quote($request->validated('items'))]);
    }
}
