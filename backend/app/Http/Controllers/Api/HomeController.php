<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BannerResource;
use App\Http\Resources\BestSellerResource;
use App\Http\Resources\ProductSummaryResource;
use App\Services\Home\BannerService;
use App\Services\Home\BestSellersService;
use App\Services\Home\DealsService;
use App\Services\Home\HomeLayoutService;
use App\Services\Home\PlatformShortcutsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Backend-driven homepage. /api/home returns the layout; every block then
 * loads its own content from its own endpoint, served by its own service.
 */
class HomeController extends Controller
{
    public function layout(HomeLayoutService $layout): JsonResponse
    {
        return response()->json(['data' => $layout->sections()]);
    }

    public function banners(BannerService $banners): AnonymousResourceCollection
    {
        return BannerResource::collection($banners->current());
    }

    public function platforms(PlatformShortcutsService $platforms): JsonResponse
    {
        return response()->json(['data' => $platforms->shortcuts()]);
    }

    public function bestSellers(Request $request, BestSellersService $bestSellers): AnonymousResourceCollection
    {
        $input = $request->validate(['limit' => ['sometimes', 'integer', 'between:1,24']]);

        return BestSellerResource::collection($bestSellers->bestSellers($input['limit'] ?? 8));
    }

    public function deals(Request $request, DealsService $deals): AnonymousResourceCollection
    {
        $input = $request->validate([
            'limit' => ['sometimes', 'integer', 'between:1,24'],
            'min_discount_percent' => ['sometimes', 'integer', 'between:0,90'],
        ]);

        return ProductSummaryResource::collection($deals->deals($input['limit'] ?? 8, $input['min_discount_percent'] ?? 40));
    }
}
