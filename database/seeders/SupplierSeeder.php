<?php

namespace Database\Seeders;

use App\Enums\PaymentTerms;
use App\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    /**
     * Seed the demo suppliers.
     */
    public function run(): void
    {
        $suppliers = [
            ['code' => 'SUP-001', 'name' => 'Nile Textiles', 'contact_person' => 'Ahmed Hassan', 'phone' => '+20 100 000 0001', 'email' => 'sales@niletextiles.test', 'payment_terms' => PaymentTerms::Credit, 'credit_days' => 30, 'credit_limit' => 50000],
            ['code' => 'SUP-002', 'name' => 'Delta Garments', 'contact_person' => 'Mona Adel', 'phone' => '+20 100 000 0002', 'email' => 'orders@deltagarments.test', 'payment_terms' => PaymentTerms::Cash, 'credit_days' => 0, 'credit_limit' => null],
            ['code' => 'SUP-003', 'name' => 'Cairo Footwear', 'contact_person' => 'Khaled Samir', 'phone' => '+20 100 000 0003', 'email' => 'hello@cairofootwear.test', 'payment_terms' => PaymentTerms::Credit, 'credit_days' => 45, 'credit_limit' => 75000],
            ['code' => 'SUP-004', 'name' => 'Alex Accessories', 'contact_person' => 'Sara Nabil', 'phone' => '+20 100 000 0004', 'email' => 'info@alexaccessories.test', 'payment_terms' => PaymentTerms::Cash, 'credit_days' => 0, 'credit_limit' => null],
            ['code' => 'SUP-005', 'name' => 'Levant Fabrics', 'contact_person' => 'Omar Farouk', 'phone' => '+20 100 000 0005', 'email' => 'contact@levantfabrics.test', 'payment_terms' => PaymentTerms::Credit, 'credit_days' => 60, 'credit_limit' => 100000],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::query()->updateOrCreate(
                ['code' => $supplier['code']],
                $supplier + [
                    'address' => 'Industrial Zone, Egypt',
                    'tax_number' => fake()->numerify('############'),
                    'balance' => 0,
                    'is_active' => true,
                    'notes' => null,
                ],
            );
        }
    }
}
