<?php

namespace App\Enums;

enum SosTypeEnum: string
{
    case MEDICAL = 'medical';
    case FIRE = 'fire';
    case SECURITY = 'security';
    case GENERAL = 'general';
}
