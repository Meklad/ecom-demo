<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Any authenticated admin may manage invoices, except that once a invoice
 * reaches a final status (paid) it becomes read-only.
 */
class InvoicePolicy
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
    public function view(User $user, Invoice $invoice): bool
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
    public function update(User $user, Invoice $invoice): Response
    {
        return $this->denyIfLocked($invoice);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Invoice $invoice): Response
    {
        return $this->denyIfLocked($invoice);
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
     * Deny the action when the invoice has reached a final status.
     */
    private function denyIfLocked(Invoice $invoice): Response
    {
        return $invoice->isLocked()
            ? Response::deny("This invoice is {$invoice->status->label()} and can no longer be modified.")
            : Response::allow();
    }
}
