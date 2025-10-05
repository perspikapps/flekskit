<?php

namespace Modules\Monkey\Actions;

use Modules\Monkey\Models\Invoice;
use Modules\Monkey\Models\AdminAction;

/**
 * Action for cancelling invoices
 *
 * @package Modules\Monkey\Actions
 * @description Provider or admin cancels pending invoice
 */
class CancelInvoice
{
    /**
     * Execute the action to cancel an invoice
     *
     * @param array $parameters Action parameters
     * @return Invoice
     * @throws \Exception If cancellation fails
     */
    public function handle(array $parameters = []): Invoice
    {
        $invoiceId = $parameters['invoice_id'];
        $userId = $parameters['user_id'];
        $reason = $parameters['reason'] ?? 'Cancelled by user';

        // Retrieve invoice
        $invoice = Invoice::findOrFail($invoiceId);

        // Validate invoice can be cancelled
        if (!$invoice->canBeCancelled()) {
            throw new \Exception('CancelInvoice.handle: Invoice cannot be cancelled');
        }

        // Validate user is provider or admin
        if ($invoice->provider_id !== $userId) {
            // Check if admin (would need to check UserRole here)
            throw new \Exception('CancelInvoice.handle: Unauthorized cancellation attempt');
        }

        // Cancel invoice
        $invoice->markAsCancelled();

        // Log action if needed
        AdminAction::create([
            'admin_id' => $userId,
            'action_type' => 'cancel_invoice',
            'target_user_id' => $invoice->end_user_id,
            'description' => $reason,
            'before_state' => ['status' => 'pending'],
            'after_state' => ['status' => 'cancelled'],
            'ip_address' => request()->ip(),
        ]);

        return $invoice;
    }
}
