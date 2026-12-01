<?php

namespace App\Enums;

enum RefundMethod: string
{
    case Cash = 'cash';
    case Card = 'card';
    case StoreCredit = 'store_credit';
    case None = 'none';
}
