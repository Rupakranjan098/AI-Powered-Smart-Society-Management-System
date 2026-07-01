<?php

namespace App\Enums;

enum ComplaintStatusEnum: string
{
    case PENDING = 'pending';
    case ASSIGNED = 'assigned';
    case ACCEPTED = 'accepted';
    case ON_THE_WAY = 'on_the_way';
    case STARTED = 'started';
    case COMPLETED = 'completed';
    case REJECTED = 'rejected';
}
