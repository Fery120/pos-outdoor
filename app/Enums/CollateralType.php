<?php

namespace App\Enums;

enum CollateralType: string
{
    case Ktp = 'ktp';
    case Sim = 'sim';
    case StudentCard = 'student_card';
    case Passport = 'passport';
    case Other = 'other';
}
