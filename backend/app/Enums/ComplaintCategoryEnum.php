<?php

namespace App\Enums;

enum ComplaintCategoryEnum: string
{
    case PLUMBING = 'plumbing';
    case ELECTRICAL = 'electrical';
    case HOUSEKEEPING = 'housekeeping';
    case LIFT = 'lift';
    case WATER = 'water';
    case PARKING = 'parking';
    case SECURITY = 'security';
    case GARDENING = 'gardening';
    case OTHER = 'other';
}
