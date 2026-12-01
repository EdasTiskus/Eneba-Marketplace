<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateOrderRequest;
use App\Http\Requests\PayOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\Checkout\CheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

// All routes here require 'auth:sanctum'. Thin controller: the rules live in
// CheckoutService; ownership is checked by OrderPolicy via Gate::authorize.
class OrderController extends Controller
{
    /** Order history, newest first. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $orders = $request->user()->orders()
            ->with('items')              // eager load: no N+1 over orders
            ->latest()
            ->paginate(20);

        return OrderResource::collection($orders);
    }

    /** Step 1: reserve keys and create a pending order. */
    public function store(CreateOrderRequest $request, CheckoutService $checkout): JsonResponse
    {
        [$order, $created] = $checkout->createOrder(
            $request->user(),
            $request->validated('items'),
            $request->validated('idempotency_key'),
        );

        // 201 for a new order, 200 when an identical retry returned the existing one.
        return (new OrderResource($this->withDetails($order)))->response()->setStatusCode($created ? 201 : 200);
    }

    public function show(Order $order): OrderResource
    {
        Gate::authorize('view', $order);

        return new OrderResource($this->withDetails($order));
    }

    /** Step 2: charge the test card; on success the keys are in the response. */
    public function pay(PayOrderRequest $request, Order $order, CheckoutService $checkout): OrderResource
    {
        Gate::authorize('pay', $order);

        return new OrderResource($this->withDetails($checkout->pay($order, $request->card())));
    }

    private function withDetails(Order $order): Order
    {
        return $order->load(['items.product', 'items.keys']);
    }
}
