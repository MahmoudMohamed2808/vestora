<?php

namespace Database\Seeders;

use App\Models\DocumentSequence;
use Illuminate\Database\Seeder;

class DocumentSequenceSeeder extends Seeder
{
    /**
     * Seed the number sequences used by the ERP documents.
     */
    public function run(): void
    {
        $sequences = [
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
        ];

        foreach ($sequences as $type => $prefix) {
            DocumentSequence::query()->updateOrCreate(
                [
                    'document_type' => $type,
                    'branch_id' => null,
                    'year' => now()->year,
                ],
                [
                    'prefix' => $prefix,
                    'last_number' => 0,
                    'padding' => 6,
                ],
            );
        }
    }
}
