<?php

namespace Modules\Monkey\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use Modules\Monkey\Actions\AssignUserRole;
use Modules\Monkey\Actions\CreateInvoice;
use Modules\Monkey\Actions\PayInvoice;
use Modules\Monkey\Actions\PurchaseTokenPackage;
use Modules\Monkey\Models\TokenBalance;
use Modules\Monkey\Enums\UserRole as UserRoleEnum;
use Modules\Monkey\Enums\InvoiceStatus;

/**
 * Tests for Invoice Workflow
 *
 * @package Modules\Monkey\Tests\Feature
 * @description Feature tests for invoice creation and payment flow
 */
class InvoiceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test provider can create invoice for end user
     *
     * @return void
     */
    public function test_provider_can_create_invoice(): void
    {
        $provider = User::factory()->create();
        $endUser = User::factory()->create();

        // Assign roles
        (new AssignUserRole())->handle([
            'user_id' => $provider->id,
            'role' => UserRoleEnum::PROVIDER,
        ]);

        (new AssignUserRole())->handle([
            'user_id' => $endUser->id,
            'role' => UserRoleEnum::END_USER,
        ]);

        // Create invoice
        $invoice = (new CreateInvoice())->handle([
            'provider_id' => $provider->id,
            'end_user_id' => $endUser->id,
            'amount' => 100.00,
            'description' => 'Test service',
        ]);

        $this->assertNotNull($invoice);
        $this->assertEquals(InvoiceStatus::PENDING, $invoice->status);
        $this->assertEquals(100.00, $invoice->amount);
    }

    /**
     * Test end user can pay invoice
     *
     * @return void
     */
    public function test_end_user_can_pay_invoice(): void
    {
        $provider = User::factory()->create();
        $endUser = User::factory()->create();

        // Assign roles
        (new AssignUserRole())->handle([
            'user_id' => $provider->id,
            'role' => UserRoleEnum::PROVIDER,
        ]);

        (new AssignUserRole())->handle([
            'user_id' => $endUser->id,
            'role' => UserRoleEnum::END_USER,
        ]);

        // Give end user tokens
        (new PurchaseTokenPackage())->handle([
            'user_id' => $endUser->id,
            'amount' => 500.00,
        ]);

        // Create invoice
        $invoice = (new CreateInvoice())->handle([
            'provider_id' => $provider->id,
            'end_user_id' => $endUser->id,
            'amount' => 100.00,
            'description' => 'Test service',
        ]);

        // Pay invoice
        $paidInvoice = (new PayInvoice())->handle([
            'invoice_id' => $invoice->id,
            'end_user_id' => $endUser->id,
        ]);

        $this->assertEquals(InvoiceStatus::PAID, $paidInvoice->status);

        // Check balances
        $endUserBalance = TokenBalance::where('user_id', $endUser->id)->first();
        $providerBalance = TokenBalance::where('user_id', $provider->id)->first();

        $this->assertEquals(400.00, $endUserBalance->balance);
        $this->assertEquals(100.00, $providerBalance->balance);
    }

    /**
     * Test insufficient balance prevents payment
     *
     * @return void
     */
    public function test_insufficient_balance_prevents_payment(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Insufficient balance');

        $provider = User::factory()->create();
        $endUser = User::factory()->create();

        // Assign roles
        (new AssignUserRole())->handle([
            'user_id' => $provider->id,
            'role' => UserRoleEnum::PROVIDER,
        ]);

        (new AssignUserRole())->handle([
            'user_id' => $endUser->id,
            'role' => UserRoleEnum::END_USER,
        ]);

        // Create invoice
        $invoice = (new CreateInvoice())->handle([
            'provider_id' => $provider->id,
            'end_user_id' => $endUser->id,
            'amount' => 100.00,
            'description' => 'Test service',
        ]);

        // Try to pay without sufficient balance
        (new PayInvoice())->handle([
            'invoice_id' => $invoice->id,
            'end_user_id' => $endUser->id,
        ]);
    }
}
