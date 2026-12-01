<?php

namespace App\Enums;

enum StocktakeType: string
{
    case Full = 'full';
    case Partial = 'partial';
}
