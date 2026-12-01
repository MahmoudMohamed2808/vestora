<?php

namespace App\Services\Finance;

use App\Models\CashierShift;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\CustomerReceivable;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Models\User;
use App\Services\Core\DocumentNumberService;

class CustomerCreditService
{
    public function __construct(private DocumentNumberService $numbers) {}

    /**
     * Called by SalesService::checkoutOnCredit inside the checkout transaction.
     * Locks the customer row (lockForUpdate), re-checks the credit limit, creates the
     * receivable and increments customers.balance in the same transaction.
     */
    public function charge(Customer $customer, Sale $sale, User $by): CustomerReceivable
    {
        throw new \LogicException('Not implemented');
    }

    /**
     * One transaction: lock the customer and the receivables in id order, reject
     * over-allocation or a payment above the open balance, create the payment and
     * allocation rows, update paid_amount/status and decrement customers.balance.
     */
    public function createPayment(Customer $customer, PaymentMethod $method, float $amount, array $allocations, User $by, ?CashierShift $shift = null): CustomerPayment
    {
        throw new \LogicException('Not implemented');
    }

    /**
     * Writes off the remaining balance with a reason. The original sale is never edited.
     */
    public function writeOff(CustomerReceivable $receivable, User $by, string $reason): CustomerReceivable
    {
        throw new \LogicException('Not implemented');
    }

    public function assertWithinCreditLimit(Customer $customer, float $amount): void
    {
        throw new \LogicException('Not implemented');
    }

    public function refreshBalance(Customer $customer): void
    {
        throw new \LogicException('Not implemented');
    }
}
