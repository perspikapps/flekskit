<?php

namespace Modules\Monkey\Actions;

use Modules\Monkey\Models\Invoice;
use Modules\Monkey\Models\UserRole;
use Modules\Monkey\Enums\UserRole as UserRoleEnum;
use Modules\Monkey\Enums\InvoiceStatus;

/**
 * Action for creating invoices
 *
 * @package Modules\Monkey\Actions
 * @description Provider creates invoice for end user
 */
class CreateInvoice
{
    /**
     * Execute the action to create an invoice
     *
     * @param array $parameters Action parameters
     * @return Invoice
     * @throws \Exception If validation fails
     */
    public function handle(array $parameters = []): Invoice
    {
        $providerId = $parameters['provider_id'];
        $endUserId = $parameters['end_user_id'];
        $amount = $parameters['amount'];
        $description = $parameters['description'];
        $expiresAt = $parameters['expires_at'] ?? null;

        // Validate provider role
        $providerRole = UserRole::where('user_id', $providerId)->first();
        if (!$providerRole || $providerRole->role !== UserRoleEnum::PROVIDER) {
            throw new \Exception('CreateInvoice.handle: Only providers can create invoices');
        }

        // Validate end user role
        $endUserRole = UserRole::where('user_id', $endUserId)->first();
        if (!$endUserRole || $endUserRole->role !== UserRoleEnum::END_USER) {
            throw new \Exception('CreateInvoice.handle: Invoices can only be created for end users');
        }

        // Validate amount
        $maxAmount = config('monkey.invoice_max_amount', 10000);
        if ($amount <= 0 || $amount > $maxAmount) {
            throw new \Exception("CreateInvoice.handle: Invalid amount. Must be between 0 and {$maxAmount}");
        }

        // Create invoice
        $invoice = Invoice::create([
            'provider_id' => $providerId,
            'end_user_id' => $endUserId,
            'amount' => $amount,
            'description' => $description,
            'status' => InvoiceStatus::PENDING,
            'expires_at' => $expiresAt,
        ]);

        return $invoice;
    }
}
