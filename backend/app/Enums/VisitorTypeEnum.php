<?php

namespace App\Enums;

enum VisitorTypeEnum: string
{
    case DELIVERY = 'delivery';
    case GUEST = 'guest';
    case CAB = 'cab';
    case SERVICE = 'service';
}
