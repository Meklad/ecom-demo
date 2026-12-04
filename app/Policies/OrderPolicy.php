<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Any authenticated admin may manage orders, except that once a order
 * reaches a final status (shipped or cancelled) it becomes read-only.
 */
class OrderPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Order $order): bool
    {
        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Order $order): Response
    {
        return $this->denyIfLocked($order);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Order $order): Response
    {
        return $this->denyIfLocked($order);
    }

    /**
     * Determine whether the user can bulk delete models.
     *
     * Locked records are filtered out individually by the bulk action.
     */
    public function deleteAny(User $user): bool
    {
        return true;
    }

    /**
     * Deny the action when the order has reached a final status.
     */
    private function denyIfLocked(Order $order): Response
    {
        return $order->isLocked()
            ? Response::deny("This order is {$order->status->label()} and can no longer be modified.")
            : Response::allow();
    }
}
