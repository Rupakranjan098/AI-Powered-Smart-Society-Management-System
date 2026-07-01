<?php

namespace App\Enums;

enum PaymentTypeEnum: string
{
    case MAINTENANCE = 'maintenance';
    case PARKING = 'parking';
    case CLUBHOUSE = 'clubhouse';
    case PENALTY = 'penalty';
}
