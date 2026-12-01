<?php

namespace App\Enums;

enum RentalPhotoType: string
{
    case Collateral = 'collateral';
    case OutCondition = 'out_condition';
    case ReturnCondition = 'return_condition';
}
