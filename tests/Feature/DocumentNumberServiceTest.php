<?php

use App\Models\Branch;
use App\Models\DocumentSequence;
use App\Services\Core\DocumentNumberService;
use Illuminate\Support\Facades\DB;

function documentNumbers(): DocumentNumberService
{
    return app(DocumentNumberService::class);
}

it('formats sequential numbers with the document prefix, year and padding', function () {
    $year = now()->year;
    $service = documentNumbers();

    $numbers = [];

    for ($i = 0; $i < 25; $i++) {
        $numbers[] = $service->next('purchase_order');
    }

    $expected = array_map(
        fn (int $number): string => sprintf('PO-%d-%06d', $year, $number),
        range(1, 25),
    );

    expect($numbers)->toBe($expected)
        ->and(array_unique($numbers))->toHaveCount(25);
});

it('keeps a separate gap-free counter per branch and document type', function () {
    $branchA = Branch::factory()->create();
    $branchB = Branch::factory()->create();
    $service = documentNumbers();

    expect($service->next('sale', $branchA->id))->toEndWith('-000001')
        ->and($service->next('sale', $branchA->id))->toEndWith('-000002')
        ->and($service->next('sale', $branchB->id))->toEndWith('-000001')
        ->and($service->next('sale'))->toEndWith('-000001')
        ->and($service->next('goods_receipt'))->toEndWith('-000001');
});

it('does not consume a number when the surrounding transaction rolls back', function () {
    $service = documentNumbers();

    try {
        DB::transaction(function () use ($service): void {
            $service->next('sale');

            throw new RuntimeException('roll back the sale');
        });
    } catch (RuntimeException) {
        // Expected: the whole transaction was rolled back.
    }

    expect($service->next('sale'))->toEndWith('-000001');
});

it('remains gap-free with interleaved transaction-style callers', function () {
    $service = documentNumbers();
    $year = now()->year;
    $numbers = [];

    foreach (range(1, 10) as $round) {
        foreach (['cashier-a', 'cashier-b', 'cashier-c'] as $worker) {
            $numbers[$worker][] = DB::transaction(fn (): string => $service->next('goods_receipt'));
        }
    }

    $all = array_merge(...array_values($numbers));

    sort($all);

    $expected = array_map(
        fn (int $number): string => sprintf('GRN-%d-%06d', $year, $number),
        range(1, 30),
    );

    expect($all)->toBe($expected)
        ->and(array_unique($all))->toHaveCount(30);
});

it('uses the configured prefix and padding of an existing sequence', function () {
    DocumentSequence::factory()->create([
        'document_type' => 'custom_document',
        'branch_id' => null,
        'year' => now()->year,
        'prefix' => 'CUS',
        'last_number' => 41,
        'padding' => 4,
    ]);

    expect(documentNumbers()->next('custom_document'))->toBe('CUS-'.now()->year.'-0042');
});

it('starts a fresh sequence in a new year', function () {
    $service = documentNumbers();

    expect($service->next('sale'))->toEndWith('-000001');

    $this->travelTo(now()->addYear());

    try {
        expect($service->next('sale'))->toBe('SAL-'.now()->year.'-000001');
    } finally {
        $this->travelBack();
    }
});

it('uses a never-resetting sequence whose year is null', function () {
    DocumentSequence::factory()->create([
        'document_type' => 'legacy_document',
        'branch_id' => null,
        'year' => null,
        'prefix' => 'LEG',
        'last_number' => 9,
        'padding' => 4,
    ]);

    expect(documentNumbers()->next('legacy_document'))->toBe('LEG-'.now()->year.'-0010');

    $this->travelTo(now()->addYear());

    try {
        expect(documentNumbers()->next('legacy_document'))->toBe('LEG-'.now()->year.'-0011');
    } finally {
        $this->travelBack();
    }
});
