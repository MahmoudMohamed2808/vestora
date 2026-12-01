<?php

namespace App\Enums;

enum PurchaseExpenseType: string
{
    case Freight = 'freight';
    case Customs = 'customs';
    case Handling = 'handling';
    case Insurance = 'insurance';
    case Other = 'other';
}
