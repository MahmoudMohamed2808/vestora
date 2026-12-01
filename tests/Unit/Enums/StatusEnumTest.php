<?php

use App\Enums\GoodsReceiptStatus;
use App\Enums\MatchStatus;
use App\Enums\OpenClosed;
use App\Enums\PaymentStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\PurchaseRequestStatus;
use App\Enums\ReservationStatus;
use App\Enums\SalePaymentStatus;
use App\Enums\SaleReturnStatus;
use App\Enums\SaleStatus;
use App\Enums\ShipmentStatus;
use App\Enums\StocktakeStatus;
use App\Enums\SupplierInvoiceStatus;
use App\Enums\SupplierReturnStatus;
use App\Enums\TransferStatus;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * The transition matrix is written independently of the enums on purpose:
 * the test fails if the implementation and the design drift apart.
 *
 * @return array<class-string, array<string, array<int, string>>>
 */
function statusTransitionMatrices(): array
{
    return [
        TransferStatus::class => [
            'Draft' => ['Approved', 'Cancelled'],
            'Approved' => ['Sent', 'Cancelled'],
            'Sent' => ['Received'],
            'Received' => [],
            'Cancelled' => [],
        ],
        StocktakeStatus::class => [
            'Draft' => ['Counting', 'Cancelled'],
            'Counting' => ['Review', 'Cancelled'],
            'Review' => ['Approved', 'Cancelled'],
            'Approved' => [],
            'Cancelled' => [],
        ],
        ReservationStatus::class => [
            'Active' => ['Released', 'Expired', 'Fulfilled'],
            'Released' => [],
            'Expired' => [],
            'Fulfilled' => [],
        ],
        PurchaseRequestStatus::class => [
            'Draft' => ['Submitted', 'Cancelled'],
            'Submitted' => ['Approved', 'Rejected', 'Cancelled'],
            'Approved' => ['Converted', 'Cancelled'],
            'Rejected' => [],
            'Converted' => [],
            'Cancelled' => [],
        ],
        PurchaseOrderStatus::class => [
            'Draft' => ['PendingApproval', 'Approved', 'Cancelled'],
            'PendingApproval' => ['Approved', 'Cancelled'],
            'Approved' => ['Sent', 'PartiallyReceived', 'Received', 'Cancelled'],
            'Sent' => ['PartiallyReceived', 'Received', 'Cancelled'],
            'PartiallyReceived' => ['Received', 'Closed'],
            'Received' => ['Closed'],
            'Closed' => [],
            'Cancelled' => [],
        ],
        GoodsReceiptStatus::class => [
            'Draft' => ['Inspecting', 'Cancelled'],
            'Inspecting' => ['Posted', 'Cancelled'],
            'Posted' => [],
            'Cancelled' => [],
        ],
        SupplierInvoiceStatus::class => [
            'Draft' => ['Matching', 'Cancelled'],
            'Matching' => ['Approved', 'ApprovedWithVariance', 'Cancelled'],
            'Approved' => ['PartiallyPaid', 'Paid'],
            'ApprovedWithVariance' => ['PartiallyPaid', 'Paid'],
            'PartiallyPaid' => ['Paid'],
            'Paid' => [],
            'Cancelled' => [],
        ],
        MatchStatus::class => [
            'Pending' => ['Matched', 'Variance'],
            'Matched' => ['Variance'],
            'Variance' => ['Matched'],
        ],
        SupplierReturnStatus::class => [
            'Draft' => ['Approved', 'Cancelled'],
            'Approved' => ['Shipped', 'Cancelled'],
            'Shipped' => ['Settled'],
            'Settled' => [],
            'Cancelled' => [],
        ],
        SaleStatus::class => [
            'Draft' => ['Held', 'Pending', 'Completed', 'Cancelled'],
            'Held' => ['Draft', 'Cancelled'],
            'Pending' => ['Confirmed', 'Cancelled'],
            'Confirmed' => ['Shipped', 'Cancelled'],
            'Shipped' => ['Completed', 'Cancelled'],
            'Completed' => ['Cancelled'],
            'Cancelled' => [],
        ],
        PaymentStatus::class => [
            'Unpaid' => ['Partial', 'Paid'],
            'Partial' => ['Paid'],
            'Paid' => ['Refunded'],
            'Refunded' => [],
        ],
        SalePaymentStatus::class => [
            'Pending' => ['Completed', 'Failed'],
            'Completed' => ['Refunded'],
            'Failed' => [],
            'Refunded' => [],
        ],
        ShipmentStatus::class => [
            'Pending' => ['Packed', 'Shipped', 'Failed'],
            'Packed' => ['Shipped', 'Failed'],
            'Shipped' => ['Delivered', 'Failed'],
            'Failed' => ['Returned'],
            'Delivered' => [],
            'Returned' => [],
        ],
        SaleReturnStatus::class => [
            'Pending' => ['Approved', 'Completed', 'Rejected'],
            'Approved' => ['Completed'],
            'Completed' => [],
            'Rejected' => [],
        ],
        OpenClosed::class => [
            'Open' => ['Closed'],
            'Closed' => [],
        ],
    ];
}

test('every status enum allows exactly its workflow transitions', function () {
    foreach (statusTransitionMatrices() as $enum => $matrix) {
        $cases = $enum::cases();

        $this->assertEqualsCanonicalizing(
            array_keys($matrix),
            array_map(fn ($case) => $case->name, $cases),
            "The transition matrix does not cover every case of {$enum}.",
        );

        foreach ($cases as $from) {
            $allowed = $matrix[$from->name];

            foreach ($cases as $to) {
                $expected = in_array($to->name, $allowed, true);

                $this->assertSame(
                    $expected,
                    $from->canTransitionTo($to),
                    "{$enum}: {$from->name} -> {$to->name} should ".($expected ? '' : 'not ').'be allowed.',
                );
            }
        }
    }
});

test('every status enum exposes translated labels and filament colours', function () {
    $validColors = ['primary', 'secondary', 'gray', 'info', 'success', 'warning', 'danger'];

    foreach (array_keys(statusTransitionMatrices()) as $enum) {
        $this->assertContains(HasLabel::class, class_implements($enum), "{$enum} must implement HasLabel.");
        $this->assertContains(HasColor::class, class_implements($enum), "{$enum} must implement HasColor.");

        foreach ($enum::cases() as $case) {
            foreach (['en', 'ar'] as $locale) {
                app()->setLocale($locale);

                $label = $case->getLabel();

                $this->assertNotSame('', $label, "{$enum}::{$case->name} has no {$locale} label.");
                $this->assertStringNotContainsString(
                    '.',
                    $label,
                    "{$enum}::{$case->name} is missing its {$locale} translation.",
                );
            }

            $this->assertContains(
                $case->getColor(),
                $validColors,
                "{$enum}::{$case->name} returns an invalid Filament colour.",
            );
        }
    }

    app()->setLocale('en');
});
