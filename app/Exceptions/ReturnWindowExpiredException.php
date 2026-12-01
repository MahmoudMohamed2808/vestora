<?php

namespace App\Exceptions;

class ReturnWindowExpiredException extends \DomainException
{
    public function __construct(public readonly int $windowDays)
    {
        parent::__construct(__('storefront.account.return_window_expired', ['days' => $windowDays]));
    }
}
