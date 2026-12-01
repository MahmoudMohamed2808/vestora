<?php

namespace App\Facades;

use App\Services\Core\DocumentNumberService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static string next(string $documentType, ?int $branchId = null)
 *
 * @see DocumentNumberService
 */
class DocNumber extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return DocumentNumberService::class;
    }
}
