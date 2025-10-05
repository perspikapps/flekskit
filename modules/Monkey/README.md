# Monkey Module - Token Banking System

A comprehensive token management module for FleksKit that enforces role-based token flows through an invoice system, manages subscription payment failures with retry logic, and provides flexible balance monitoring.

## Features

### User Role System
- **Provider Accounts**: Can only receive tokens through invoices
- **End User Accounts**: Can transfer tokens to providers by paying invoices and purchase token packages
- **Administrator Accounts**: Unrestricted transfer capabilities with audit trails

### Invoice System
- Providers create invoices for end users
- End users pay invoices with atomic transactions
- Invoice status tracking (pending, paid, expired, cancelled)
- Configurable invoice expiration

### Subscription Management
- Hard limit of one active subscription per user
- Automatic payment retry after 72 hours
- Subscription states: active, pending_retry, suspended, cancelled
- Manual reactivation required after suspension

### Balance Monitoring
- Configurable monitoring rules (token removal, token rewards)
- Scheduled evaluation (daily/weekly/monthly)
- User notifications before rule execution
- Complete audit trail of all rule executions

### Security & Compliance
- Immutable transaction logs with checksums
- Admin action logging with IP addresses
- Role-based access control
- Rate limiting on invoice creation
- Suspicious pattern detection

## Installation

The module is already enabled in `modules_statuses.json`.

Run migrations:
```bash
php artisan module:migrate Monkey
```

## Database Schema

The module creates the following tables (all prefixed with `monkey_`):

- `monkey_user_roles` - User role assignments
- `monkey_token_balances` - Token balance tracking
- `monkey_invoices` - Invoice management
- `monkey_subscriptions` - Subscription tracking
- `monkey_subscription_attempts` - Payment retry history
- `monkey_monitoring_rules` - Balance monitoring rules
- `monkey_rule_executions` - Rule execution audit trail
- `monkey_token_transactions` - Immutable transaction log (cannot be modified or deleted)
- `monkey_admin_actions` - Admin action audit trail

## Usage

### Assign User Roles

```php
use Modules\Monkey\Actions\AssignUserRole;
use Modules\Monkey\Enums\UserRole;

$action = new AssignUserRole();
$userRole = $action->handle([
    'user_id' => 1,
    'role' => UserRole::PROVIDER,
]);
```

### Create Invoice (Provider)

```php
use Modules\Monkey\Actions\CreateInvoice;

$action = new CreateInvoice();
$invoice = $action->handle([
    'provider_id' => 1,
    'end_user_id' => 2,
    'amount' => 100.00,
    'description' => 'Service provided',
    'expires_at' => now()->addDays(30),
]);
```

### Pay Invoice (End User)

```php
use Modules\Monkey\Actions\PayInvoice;

$action = new PayInvoice();
$invoice = $action->handle([
    'invoice_id' => 1,
    'end_user_id' => 2,
]);
```

### Purchase Tokens

```php
use Modules\Monkey\Actions\PurchaseTokenPackage;

$action = new PurchaseTokenPackage();
$balance = $action->handle([
    'user_id' => 2,
    'amount' => 500.00,
    'package_name' => 'Starter Package',
]);
```

## Configuration

Edit `config/monkey.php` or set environment variables:

```env
MONKEY_INVOICE_MAX_AMOUNT=10000
MONKEY_INVOICE_RATE_LIMIT=50
MONKEY_INVOICE_EXPIRY_DAYS=30
MONKEY_SUBSCRIPTION_RETRY_DELAY_HOURS=72
MONKEY_RULE_EVALUATION_ENABLED=true
MONKEY_SUSPICIOUS_INVOICE_THRESHOLD=100
```

## Admin Panel

Access the Monkey admin panel through Filament:
- **Token Banking** cluster in the admin navigation
- Manage invoices, subscriptions, and monitoring rules
- View transaction history and audit logs

## Action Pattern

All business logic follows the Action pattern with a single `handle()` method:

- `CreateInvoice` - Provider creates invoice
- `PayInvoice` - End user pays invoice
- `AssignUserRole` - Assign user role
- `PurchaseTokenPackage` - End user purchases tokens

More actions can be added in `app/Actions/`.

## Enums

- `UserRole` - end_user, provider, administrator
- `InvoiceStatus` - pending, paid, expired, cancelled
- `SubscriptionStatus` - active, pending_retry, suspended, cancelled
- `TransactionType` - purchase, invoice_payment, admin_adjustment, rule_removal, rule_reward, subscription_payment
- `RuleActionType` - remove_tokens, reward_tokens

## Security

- Token transactions are immutable (cannot be modified or deleted after creation)
- All transactions include checksums for integrity verification
- Admin actions are logged with IP addresses and before/after states
- Role-based validation on every transfer
- Atomic database transactions for balance changes

## License

Part of the FleksKit ecosystem.
