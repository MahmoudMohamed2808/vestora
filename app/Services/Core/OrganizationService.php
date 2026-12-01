<?php

namespace App\Services\Core;

use App\Models\Branch;
use App\Models\DocumentSequence;
use App\Models\PaymentMethod;
use App\Models\Register;
use App\Models\StockLevel;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;

/**
 * Administrative operations that are not part of a document workflow:
 * activating lookups, assigning users and resetting security state.
 *
 * Every method authorises the acting user and records an activity entry so
 * the Filament actions stay thin and auditable.
 */
class OrganizationService
{
    public function setBranchActive(Branch $branch, bool $isActive, User $by): Branch
    {
        Gate::forUser($by)->authorize('update', $branch);

        return $this->updateAndLog(
            $branch,
            ['is_active' => $isActive],
            $by,
            $isActive ? 'branch-activated' : 'branch-deactivated',
        );
    }

    public function setBranchOnlineFulfillment(Branch $branch, bool $isEnabled, User $by): Branch
    {
        Gate::forUser($by)->authorize('update', $branch);

        return $this->updateAndLog(
            $branch,
            ['is_online_fulfillment' => $isEnabled],
            $by,
            $isEnabled ? 'branch-online-fulfilment-enabled' : 'branch-online-fulfilment-disabled',
        );
    }

    public function setWarehouseActive(Warehouse $warehouse, bool $isActive, User $by): Warehouse
    {
        Gate::forUser($by)->authorize('update', $warehouse);

        return $this->updateAndLog(
            $warehouse,
            ['is_active' => $isActive],
            $by,
            $isActive ? 'warehouse-activated' : 'warehouse-deactivated',
        );
    }

    public function setWarehouseSellable(Warehouse $warehouse, bool $isSellable, User $by): Warehouse
    {
        Gate::forUser($by)->authorize('update', $warehouse);

        return $this->updateAndLog(
            $warehouse,
            ['is_sellable' => $isSellable],
            $by,
            $isSellable ? 'warehouse-marked-sellable' : 'warehouse-marked-not-sellable',
        );
    }

    public function setRegisterActive(Register $register, bool $isActive, User $by): Register
    {
        Gate::forUser($by)->authorize('update', $register);

        return $this->updateAndLog(
            $register,
            ['is_active' => $isActive],
            $by,
            $isActive ? 'register-activated' : 'register-deactivated',
        );
    }

    public function setPaymentMethodActive(PaymentMethod $paymentMethod, bool $isActive, User $by): PaymentMethod
    {
        Gate::forUser($by)->authorize('update', $paymentMethod);

        return $this->updateAndLog(
            $paymentMethod,
            ['is_active' => $isActive],
            $by,
            $isActive ? 'payment-method-activated' : 'payment-method-deactivated',
        );
    }

    public function setUserActive(User $user, bool $isActive, User $by): User
    {
        Gate::forUser($by)->authorize('update', $user);

        return $this->updateAndLog(
            $user,
            ['is_active' => $isActive],
            $by,
            $isActive ? 'user-activated' : 'user-deactivated',
        );
    }

    public function assignUserBranch(User $user, ?Branch $branch, ?Warehouse $warehouse, User $by): User
    {
        Gate::forUser($by)->authorize('update', $user);

        if ($warehouse !== null && $branch !== null && $warehouse->branch_id !== $branch->getKey()) {
            throw new \InvalidArgumentException('The selected warehouse does not belong to the selected branch.');
        }

        return $this->updateAndLog(
            $user,
            [
                'branch_id' => $branch?->getKey(),
                'default_warehouse_id' => $warehouse?->getKey(),
            ],
            $by,
            'user-branch-assigned',
        );
    }

    public function sendPasswordResetLink(User $user, User $by): void
    {
        Gate::forUser($by)->authorize('update', $user);

        Password::broker()->sendResetLink(['email' => $user->email]);

        $this->log($user, $by, 'user-password-reset-link-sent');
    }

    public function sendEmailVerification(User $user, User $by): void
    {
        Gate::forUser($by)->authorize('update', $user);

        $user->sendEmailVerificationNotification();

        $this->log($user, $by, 'user-verification-email-sent');
    }

    public function resetTwoFactor(User $user, User $by): User
    {
        Gate::forUser($by)->authorize('update', $user);

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        $this->log($user, $by, 'user-two-factor-reset');

        return $user->refresh();
    }

    public function resetDocumentSequence(DocumentSequence $sequence, User $by): DocumentSequence
    {
        Gate::forUser($by)->authorize('update', $sequence);

        if (! $by->hasAnyRole(['super-admin', 'admin'])) {
            throw new AuthorizationException('Only administrators may reset a document sequence.');
        }

        $previous = $sequence->last_number;

        return DB::transaction(function () use ($sequence, $by, $previous): DocumentSequence {
            $sequence->forceFill(['last_number' => 0])->save();

            $this->log($sequence, $by, 'document-sequence-reset', [
                'previous_last_number' => $previous,
            ]);

            return $sequence->refresh();
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function warehouseStockRows(Warehouse $warehouse): array
    {
        return StockLevel::query()
            ->where('warehouse_id', $warehouse->getKey())
            ->with('variant.product')
            ->orderBy('product_variant_id')
            ->get()
            ->map(fn (StockLevel $level): array => [
                'sku' => $level->variant?->sku,
                'product' => $level->variant?->product?->name,
                'on_hand' => $level->on_hand,
                'reserved' => $level->reserved,
                'damaged' => $level->damaged,
                'available' => $level->available,
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function updateAndLog(User|Branch|Warehouse|Register|PaymentMethod|DocumentSequence $model, array $attributes, User $by, string $event): User|Branch|Warehouse|Register|PaymentMethod|DocumentSequence
    {
        return DB::transaction(function () use ($model, $attributes, $by, $event): User|Branch|Warehouse|Register|PaymentMethod|DocumentSequence {
            $old = [];

            foreach (array_keys($attributes) as $key) {
                $old[$key] = $model->getAttribute($key);
            }

            $model->forceFill($attributes)->save();

            $this->log($model, $by, $event, ['old' => $old, 'new' => $attributes]);

            return $model->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    private function log(User|Branch|Warehouse|Register|PaymentMethod|DocumentSequence $model, User $by, string $event, array $properties = []): void
    {
        activity('organization')
            ->performedOn($model)
            ->causedBy($by)
            ->withProperties($properties)
            ->log($event);
    }
}
