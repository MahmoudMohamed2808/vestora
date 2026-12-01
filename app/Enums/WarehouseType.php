<?php

namespace App\Enums;

enum WarehouseType: string
{
    case Main = 'main';
    case Branch = 'branch';
    case Backroom = 'backroom';
    case Damaged = 'damaged';
}
