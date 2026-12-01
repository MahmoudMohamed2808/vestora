<?php

namespace App\Services\Core;

use App\Models\DocumentSequence;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DocumentNumberService
{
    /**
     * Default prefixes for the documents shipped with the ERP. A sequence row
     * already present in the database always wins over this map.
     *
     * @var array<string, string>
     */
    private const PREFIXES = [
        'sale' => 'SAL',
        'sale_return' => 'SRET',
        'purchase_request' => 'PR',
        'purchase_order' => 'PO',
        'goods_receipt' => 'GRN',
        'supplier_invoice' => 'SINV',
        'supplier_return' => 'SR',
        'stock_transfer' => 'TRF',
        'stocktake' => 'STK',
        'customer_receivable' => 'AR',
        'customer_payment' => 'CREC',
        'supplier_payment' => 'SPAY',
        'expense' => 'EXP',
        'product_barcode' => 'BAR',
    ];

    /**
     * Next number like "PO-2026-000123". Uses document_sequences with lockForUpdate(),
     * so numbers are unique and gap-free per (type, branch, year).
     */
    public function next(string $documentType, ?int $branchId = null): string
    {
        $documentType = Str::lower(trim($documentType));
        $year = (int) now()->year;

        return DB::transaction(function () use ($documentType, $branchId, $year): string {
            $sequence = $this->findSequence($documentType, $branchId, $year)
                ?? $this->findSequence($documentType, $branchId, null);

            if ($sequence === null) {
                // insertOrIgnore tolerates another worker creating the same
                // (type, branch, year) row between our lookup and this insert.
                DocumentSequence::query()->insertOrIgnore([
                    'document_type' => $documentType,
                    'branch_id' => $branchId,
                    'prefix' => $this->prefixFor($documentType),
                    'year' => $year,
                    'last_number' => 0,
                    'padding' => 6,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $sequence = $this->findSequence($documentType, $branchId, $year);

                if ($sequence === null) {
                    throw new \RuntimeException("Unable to create a number sequence for [{$documentType}].");
                }
            }

            $sequence->last_number++;
            $sequence->save();

            $number = str_pad((string) $sequence->last_number, $sequence->padding, '0', STR_PAD_LEFT);

            return "{$sequence->prefix}-{$year}-{$number}";
        }, 5);
    }

    private function findSequence(string $documentType, ?int $branchId, ?int $year): ?DocumentSequence
    {
        $query = DocumentSequence::query()->where('document_type', $documentType);

        $branchId === null
            ? $query->whereNull('branch_id')
            : $query->where('branch_id', $branchId);

        $year === null
            ? $query->whereNull('year')
            : $query->where('year', $year);

        return $query->lockForUpdate()->first();
    }

    private function prefixFor(string $documentType): string
    {
        if (isset(self::PREFIXES[$documentType])) {
            return self::PREFIXES[$documentType];
        }

        $words = preg_split('/[^a-z0-9]+/', $documentType, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (count($words) > 1) {
            return Str::upper(implode('', array_map(fn (string $word): string => $word[0], $words)));
        }

        return Str::upper(substr($documentType, 0, 3)) ?: 'DOC';
    }
}
