<?php

namespace App\Enums;

enum PaymentMethodType: string
{
    case Cash = 'cash';
    case Card = 'card';
    case Wallet = 'wallet';
    case Bank = 'bank';
    case Online = 'online';
    case Cod = 'cod';
}
