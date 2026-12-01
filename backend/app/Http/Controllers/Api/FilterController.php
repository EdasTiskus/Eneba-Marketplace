<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Catalog\ProductCatalog;
use Illuminate\Http\JsonResponse;

// Filter options for the Store page (platforms, regions, types, price range).
// Coming from the API means the frontend has nothing hardcoded.
class FilterController extends Controller
{
    public function __invoke(ProductCatalog $catalog): JsonResponse
    {
        return response()->json(['data' => $catalog->filters()]);
    }
}
