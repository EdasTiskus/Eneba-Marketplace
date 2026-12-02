<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductIndexRequest;
use App\Services\Catalog\ProductCatalog;
use Illuminate\Http\JsonResponse;

// Filter options for the Store page (platforms, regions, types, price range).
// Coming from the API means the frontend has nothing hardcoded.
// Takes the same query parameters as GET /api/products (same FormRequest),
// so the counts can follow the current search and filters.
class FilterController extends Controller
{
    public function __invoke(ProductIndexRequest $request, ProductCatalog $catalog): JsonResponse
    {
        return response()->json(['data' => $catalog->filters($request->validated())]);
    }
}
