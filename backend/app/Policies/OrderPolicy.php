<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Who may see or pay an order: only its owner.
 * Laravel finds this class by naming convention (Order -> OrderPolicy).
 *
 * Someone else's order answers "not found" (404) rather than "forbidden"
 * (403): a 403 would confirm that an order with that id exists.
 */
class OrderPolicy
{
    public function view(User $user, Order $order): Response
    {
        return $order->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }

    public function pay(User $user, Order $order): Response
    {
        return $this->view($user, $order);
    }
}
