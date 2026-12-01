<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Every model that receives the Shield CRUD permission set.
     *
     * @var array<int, string>
     */
    private const MODELS = [
        'Addon', 'BackInStockRequest', 'Banner', 'Branch', 'Brand', 'CashierShift',
        'CashMovement', 'Category', 'Color', 'ContentPage', 'CostAdjustment',
        'Coupon', 'Customer', 'CustomerAddress', 'CustomerPayment',
        'CustomerPaymentAllocation', 'CustomerReceivable', 'DailyClosing',
        'DocumentSequence', 'Expense', 'ExpenseCategory', 'GoodsReceipt',
        'GoodsReceiptItem', 'NewsletterSubscriber', 'PaymentMethod', 'Product',
        'ProductBarcode', 'ProductVariant', 'PurchaseExpense', 'PurchaseOrder',
        'PurchaseOrderItem', 'PurchaseRequest', 'PurchaseRequestItem', 'Register', 'Role',
        'Sale', 'SaleItem', 'SalePayment', 'SaleReturn', 'SaleReturnItem',
        'SaleShipment', 'ShippingZone', 'Size', 'SizeGroup', 'StockLevel',
        'StockMovement', 'StockReservation', 'Stocktake', 'StocktakeItem',
        'StockTransfer', 'StockTransferItem', 'Supplier', 'SupplierInvoice',
        'SupplierInvoiceItem', 'SupplierPayment', 'SupplierPaymentAllocation',
        'SupplierReturn', 'SupplierReturnItem', 'TaxRate', 'User', 'Warehouse',
        'WishlistItem',
    ];

    /**
     * @var array<int, string>
     */
    private const CRUD_ABILITIES = [
        'ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny',
        'Restore', 'ForceDelete', 'ForceDeleteAny', 'RestoreAny', 'Replicate', 'Reorder',
    ];

    /**
     * @var array<int, string>
     */
    private const CUSTOM_PERMISSIONS = [
        'approve-purchase-request',
        'approve-purchase-order',
        'approve-transfer',
        'approve-stocktake-variance',
        'approve-invoice-variance',
        'approve-supplier-return',
        'approve-sale-return',
        'post-goods-receipt',
        'quick-purchase',
        'manual-stock-adjustment',
        'apply-discount',
        'approve-discount',
        'cancel-sale',
        'override-negative-stock',
        'view-cost',
        'view-margin',
        'close-shift',
        'force-close-shift',
        'reopen-day',
        'manage-addons',
    ];

    /**
     * @var array<int, string>
     */
    private const ROLES = [
        'super-admin',
        'owner',
        'admin',
        'branch-manager',
        'cashier',
        'warehouse-keeper',
        'purchaser',
        'purchasing-manager',
        'accountant',
        'online-orders-agent',
        'online-orders-clerk',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = $this->permissions();
        $now = now();

        Permission::query()->insertOrIgnore(array_map(fn (string $name): array => [
            'name' => $name,
            'guard_name' => 'web',
            'created_at' => $now,
            'updated_at' => $now,
        ], $permissions));

        Role::query()->insertOrIgnore(array_map(fn (string $name): array => [
            'name' => $name,
            'guard_name' => 'web',
            'created_at' => $now,
            'updated_at' => $now,
        ], self::ROLES));

        $roleIds = Role::query()->whereIn('name', self::ROLES)->pluck('id', 'name');
        $permissionIds = Permission::query()->whereIn('name', $permissions)->pluck('id', 'name');
        $pivotTable = config('permission.table_names.role_has_permissions', 'role_has_permissions');

        DB::table($pivotTable)->whereIn('role_id', $roleIds->values()->all())->delete();

        $pivot = [];

        foreach ($this->rolePermissions() as $roleName => $rolePermissions) {
            $roleId = $roleIds->get($roleName);

            if ($roleId === null) {
                continue;
            }

            foreach ($rolePermissions as $permissionName) {
                $permissionId = $permissionIds->get($permissionName);

                if ($permissionId !== null) {
                    $pivot[] = ['role_id' => $roleId, 'permission_id' => $permissionId];
                }
            }
        }

        foreach (array_chunk($pivot, 500) as $chunk) {
            DB::table($pivotTable)->insertOrIgnore($chunk);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * @return array<int, string>
     */
    private function permissions(): array
    {
        $permissions = [];

        foreach (self::MODELS as $model) {
            foreach (self::CRUD_ABILITIES as $ability) {
                $permissions[] = "{$ability}:{$model}";
            }
        }

        return array_values(array_unique([...$permissions, ...self::CUSTOM_PERMISSIONS]));
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function rolePermissions(): array
    {
        $all = $this->permissions();

        $view = fn (string ...$models): array => $this->expand($models, ['ViewAny', 'View']);
        $manage = fn (string ...$models): array => $this->expand($models, ['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny']);

        $onlineOrders = array_merge(
            $view('Branch', 'Product', 'ProductVariant', 'ProductBarcode', 'StockLevel', 'Warehouse', 'ShippingZone', 'Coupon', 'PaymentMethod', 'Sale', 'SaleItem', 'SalePayment', 'SaleReturn', 'SaleReturnItem', 'StockReservation'),
            [
                'Create:Sale', 'Update:Sale',
                'Create:SaleItem', 'Update:SaleItem', 'Delete:SaleItem',
                'Create:SalePayment',
                'Create:SaleReturn', 'Create:SaleReturnItem',
                'ViewAny:Customer', 'View:Customer', 'Create:Customer', 'Update:Customer',
                'ViewAny:CustomerAddress', 'View:CustomerAddress', 'Create:CustomerAddress', 'Update:CustomerAddress',
                'Update:StockReservation',
                'ViewAny:SaleShipment', 'View:SaleShipment', 'Create:SaleShipment', 'Update:SaleShipment',
                'cancel-sale',
            ],
        );

        return [
            'super-admin' => $all,
            'owner' => $all,
            'admin' => $all,

            'branch-manager' => array_merge(
                $manage('Warehouse', 'Register', 'StockTransfer', 'Stocktake', 'PurchaseRequest', 'PurchaseOrder', 'GoodsReceipt', 'SupplierReturn', 'SaleReturn', 'Customer', 'Coupon', 'ShippingZone', 'Expense', 'ExpenseCategory', 'PaymentMethod', 'SupplierInvoice'),
                $view('Branch', 'Product', 'ProductVariant', 'ProductBarcode', 'Category', 'Brand', 'Color', 'SizeGroup', 'Size', 'StockLevel', 'StockMovement', 'Supplier', 'SupplierPayment', 'Sale', 'SaleItem', 'SalePayment', 'SaleShipment', 'CashierShift', 'DailyClosing', 'DocumentSequence', 'CustomerPayment', 'CustomerReceivable', 'CostAdjustment', 'PurchaseExpense', 'TaxRate', 'User'),
                ['Create:User', 'Update:User'],
                [
                    'approve-purchase-request', 'approve-transfer', 'approve-stocktake-variance',
                    'approve-supplier-return', 'approve-sale-return', 'approve-invoice-variance',
                    'post-goods-receipt', 'manual-stock-adjustment', 'apply-discount',
                    'approve-discount', 'cancel-sale', 'override-negative-stock', 'view-cost',
                    'view-margin', 'close-shift', 'force-close-shift', 'reopen-day',
                ],
            ),

            'cashier' => array_merge(
                $view('Branch', 'Product', 'ProductVariant', 'ProductBarcode', 'StockLevel', 'PaymentMethod', 'DailyClosing', 'Register', 'Coupon', 'ShippingZone', 'CashierShift'),
                [
                    'ViewAny:Sale', 'View:Sale', 'Create:Sale', 'Update:Sale',
                    'ViewAny:SaleItem', 'View:SaleItem', 'Create:SaleItem', 'Update:SaleItem', 'Delete:SaleItem',
                    'ViewAny:SalePayment', 'View:SalePayment', 'Create:SalePayment',
                    'ViewAny:SaleReturn', 'View:SaleReturn', 'Create:SaleReturn',
                    'ViewAny:SaleReturnItem', 'View:SaleReturnItem', 'Create:SaleReturnItem',
                    'ViewAny:Customer', 'View:Customer', 'Create:Customer', 'Update:Customer',
                    'ViewAny:CustomerPayment', 'View:CustomerPayment', 'Create:CustomerPayment',
                    'Update:CashierShift',
                    'apply-discount', 'cancel-sale', 'close-shift',
                ],
            ),

            'warehouse-keeper' => array_merge(
                $view('Branch', 'Product', 'ProductVariant', 'ProductBarcode', 'Category', 'Brand', 'Color', 'SizeGroup', 'Size', 'StockLevel', 'StockMovement', 'PurchaseOrder', 'PurchaseRequest', 'GoodsReceipt', 'SupplierReturn', 'Supplier', 'CostAdjustment', 'PurchaseExpense', 'Register', 'Sale', 'SaleReturn', 'Customer', 'DocumentSequence', 'ShippingZone', 'TaxRate'),
                [
                    'Update:Warehouse', 'Update:StockLevel',
                    'ViewAny:StockTransfer', 'View:StockTransfer', 'Create:StockTransfer', 'Update:StockTransfer',
                    'ViewAny:Stocktake', 'View:Stocktake', 'Create:Stocktake', 'Update:Stocktake',
                    'Create:PurchaseRequest',
                    'Create:GoodsReceipt', 'Update:GoodsReceipt',
                    'Create:SupplierReturn', 'Update:SupplierReturn',
                    'approve-stocktake-variance', 'manual-stock-adjustment', 'post-goods-receipt', 'view-cost',
                ],
            ),

            'purchaser' => array_merge(
                $view('Product', 'ProductVariant', 'ProductBarcode', 'Category', 'Brand', 'Color', 'SizeGroup', 'Size', 'StockLevel', 'StockMovement', 'Warehouse', 'GoodsReceipt', 'SupplierReturn', 'PurchaseExpense', 'SupplierPayment', 'DocumentSequence', 'CostAdjustment', 'TaxRate'),
                $manage('Supplier', 'PurchaseRequest', 'PurchaseOrder'),
                ['ViewAny:SupplierInvoice', 'View:SupplierInvoice', 'Create:SupplierInvoice', 'Update:SupplierInvoice'],
                ['approve-purchase-request', 'approve-purchase-order', 'quick-purchase', 'view-cost'],
            ),

            'purchasing-manager' => array_merge(
                $view('Product', 'ProductVariant', 'ProductBarcode', 'Category', 'Brand', 'Color', 'SizeGroup', 'Size', 'StockLevel', 'StockMovement', 'Warehouse', 'GoodsReceipt', 'DocumentSequence', 'CostAdjustment', 'TaxRate', 'SupplierPayment'),
                $manage('Supplier', 'PurchaseRequest', 'PurchaseOrder', 'SupplierInvoice', 'SupplierReturn', 'PurchaseExpense', 'SupplierPayment'),
                [
                    'approve-purchase-request', 'approve-purchase-order', 'approve-supplier-return',
                    'approve-invoice-variance', 'quick-purchase', 'view-cost', 'view-margin',
                ],
            ),

            'accountant' => array_merge(
                $view('Branch', 'Sale', 'SaleItem', 'SaleReturn', 'SaleReturnItem', 'Customer', 'Supplier', 'PurchaseOrder', 'GoodsReceipt', 'CostAdjustment', 'DocumentSequence', 'DailyClosing', 'CashierShift', 'StockLevel', 'Product', 'ProductVariant', 'TaxRate'),
                $manage('SupplierInvoice', 'SupplierPayment', 'SupplierPaymentAllocation', 'CustomerPayment', 'CustomerPaymentAllocation', 'CustomerReceivable', 'Expense', 'ExpenseCategory', 'PaymentMethod', 'PurchaseExpense'),
                ['approve-invoice-variance', 'view-cost', 'view-margin'],
            ),

            'online-orders-agent' => $onlineOrders,
            'online-orders-clerk' => $onlineOrders,
        ];
    }

    /**
     * @param  array<int, string>  $models
     * @param  array<int, string>  $abilities
     * @return array<int, string>
     */
    private function expand(array $models, array $abilities): array
    {
        $permissions = [];

        foreach ($models as $model) {
            foreach ($abilities as $ability) {
                $permissions[] = "{$ability}:{$model}";
            }
        }

        return $permissions;
    }
}
