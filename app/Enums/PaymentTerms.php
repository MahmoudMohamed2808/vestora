<?php

namespace App\Enums;

enum PaymentTerms: string
{
    case Cash = 'cash';
    case Credit = 'credit';
}
