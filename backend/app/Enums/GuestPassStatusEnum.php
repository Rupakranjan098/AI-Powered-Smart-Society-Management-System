<?php

namespace App\Enums;

enum GuestPassStatusEnum: string
{
    case PENDING = 'pending';
    case USED = 'used';
    case EXPIRED = 'expired';
}
