<?php

namespace App\Enums;

enum PaymentType: string
{
    case Payment = 'payment';
    case DepositIn = 'deposit_in';
    case DepositRefund = 'deposit_refund';
}
