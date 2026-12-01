<?php

use App\Enums\PurchaseOrderStatus;
use App\Enums\SaleStatus;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;

/**
 * @return array<int, class-string<Model>>
 */
function erpModelClasses(): array
{
    return collect(glob(app_path('Models/*.php')))
        ->map(fn (string $path): string => 'App\\Models\\'.basename($path, '.php'))
        ->values()
        ->all();
}

/**
 * @param  class-string<Model>  $modelClass
 * @return array<int, string>
 */
function erpRelationMethods(string $modelClass): array
{
    $reflection = new ReflectionClass($modelClass);
    $relations = [];

    foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
        if ($method->getDeclaringClass()->getName() !== $modelClass) {
            continue;
        }

        // Only inspect relations declared in the model itself, not package traits.
        if ($method->getFileName() !== $reflection->getFileName()) {
            continue;
        }

        if ($method->getNumberOfRequiredParameters() > 0) {
            continue;
        }

        $returnType = $method->getReturnType();

        if (! $returnType instanceof ReflectionNamedType || $returnType->isBuiltin()) {
            continue;
        }

        if (is_a($returnType->getName(), Relation::class, true)) {
            $relations[] = $method->getName();
        }
    }

    return $relations;
}

it('loads every model relationship and returns the expected type', function () {
    $failures = [];

    foreach (erpModelClasses() as $modelClass) {
        /** @var Model $model */
        $model = $modelClass::factory()->create();

        foreach (erpRelationMethods($modelClass) as $relationName) {
            try {
                $relation = $model->{$relationName}();
                $relatedClass = $relation->getRelated()::class;

                $model->load($relationName);
                $value = $model->{$relationName};

                if ($value instanceof Collection) {
                    foreach ($value as $related) {
                        expect($related)->toBeInstanceOf($relatedClass);
                    }

                    continue;
                }

                if ($value !== null) {
                    expect($value)->toBeInstanceOf($relatedClass);
                }
            } catch (Throwable $exception) {
                $failures[] = $modelClass.'::'.$relationName.'() - '.$exception->getMessage();
            }
        }
    }

    expect($failures)->toBe([]);
});

it('eager loads many-to-many relations without lazy loading', function () {
    $product = Product::factory()->create();

    $product->load('suppliers');

    expect($product->suppliers)->toBeInstanceOf(Collection::class);
    expect($product->suppliers()->getRelated())->toBeInstanceOf(Model::class);
    expect($product->suppliers())->toBeInstanceOf(BelongsToMany::class);
});

it('blocks stock movement updates and deletes', function () {
    $movement = StockMovement::factory()->create();

    expect(fn () => $movement->update(['quantity' => 99]))
        ->toThrow(LogicException::class, 'Stock movements are immutable.');

    expect(fn () => $movement->delete())
        ->toThrow(LogicException::class, 'Stock movements cannot be deleted.');
});

it('provides common status factory states', function () {
    $sale = Sale::factory()->completed()->create();
    $order = PurchaseOrder::factory()->approved()->create();

    expect($sale->status)->toBe(SaleStatus::Completed);
    expect($order->status)->toBe(PurchaseOrderStatus::Approved);
});
