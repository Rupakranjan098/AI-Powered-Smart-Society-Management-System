<?php

namespace App\Enums;

enum PlanTypeEnum: string
{
    case BASIC = 'basic';
    case STANDARD = 'standard';
    case ENTERPRISE = 'enterprise';
}
