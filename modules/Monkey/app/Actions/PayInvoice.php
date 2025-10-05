<?php

namespace Modules\Monkey\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Monkey\Models\Invoice;
use Modules\Monkey\Models\TokenBalance;
use Modules\Monkey\Models\TokenTransaction;
use Modules\Monkey\Enums\TransactionType;

/**
 * Action for paying invoices
 *
 * @package Modules\Monkey\Actions
 * @description End user pays provider invoice
 */
class PayInvoice
{
    /**
     * Execute the action to pay an invoice
     *
     * @param array $parameters Action parameters
     * @return Invoice
     * @throws \Exception If payment fails
     */
    public function handle(array $parameters = []): Invoice
    {
        $invoiceId = $parameters['invoice_id'];
        $endUserId = $parameters['end_user_id'];

        // Retrieve invoice
        $invoice = Invoice::findOrFail($invoiceId);

        // Validate invoice can be paid
        if (!$invoice->canBePaid()) {
            throw new \Exception('PayInvoice.handle: Invoice cannot be paid');
        }

        // Validate correct end user
        if ($invoice->end_user_id !== $endUserId) {
            throw new \Exception('PayInvoice.handle: Unauthorized payment attempt');
        }

        // Atomic transaction
        DB::transaction(function () use ($invoice, $endUserId) {
            // Get balances
            $endUserBalance = TokenBalance::firstOrCreate(
                ['user_id' => $endUserId],
                ['balance' => 0]
            );

            $providerBalance = TokenBalance::firstOrCreate(
                ['user_id' => $invoice->provider_id],
                ['balance' => 0]
            );

            // Check sufficient balance
            if ($endUserBalance->balance < $invoice->amount) {
                throw new \Exception('PayInvoice.handle: Insufficient balance');
            }

            // Deduct from end user
            $endUserBalance->deductTokens($invoice->amount);

            // Credit to provider
            $providerBalance->addTokens($invoice->amount);

            // Mark invoice as paid
            $invoice->markAsPaid();

            // Create immutable transaction record
            TokenTransaction::createTransaction([
                'from_user_id' => $endUserId,
                'to_user_id' => $invoice->provider_id,
                'amount' => $invoice->amount,
                'type' => TransactionType::INVOICE_PAYMENT,
                'description' => "Invoice payment: {$invoice->description}",
                'reference_type' => Invoice::class,
                'reference_id' => $invoice->id,
            ]);
        });

        return $invoice->fresh();
    }
}
