<?php

namespace App\Exceptions;

class InvalidStatusTransitionException extends \DomainException
{
    public static function for(object $model, \BackedEnum $from, \BackedEnum $to): self
    {
        return new self(class_basename($model).": cannot move from {$from->value} to {$to->value}.");
    }
}
