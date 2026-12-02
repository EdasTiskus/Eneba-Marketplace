<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductIndexRequest;
use App\Http\Resources\ProductDetailResource;
use App\Http\Resources\ProductSummaryResource;
use App\Services\Catalog\ProductCatalog;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

// Thin controller: validate (FormRequest) -> service -> resource.
// ProductCatalog is injected by Laravel's service container (like DI in ASP.NET Core).
class ProductController extends Controller
{
    public function index(ProductIndexRequest $request, ProductCatalog $catalog): AnonymousResourceCollection
    {
        $products = $catalog->list($request->validated(), $request->integer('per_page', ProductCatalog::DEFAULT_PER_PAGE));

        return ProductSummaryResource::collection($products);   // adds pagination meta/links
    }

    public function show(string $slug, ProductCatalog $catalog): ProductDetailResource
    {
        return new ProductDetailResource($catalog->findBySlug($slug));
    }
}
