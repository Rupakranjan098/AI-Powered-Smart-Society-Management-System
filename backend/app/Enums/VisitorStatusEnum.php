<?php

namespace App\Enums;

enum VisitorStatusEnum: string
{
    case PENDING = 'pending';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case ENTERED = 'entered';
    case EXITED = 'exited';
}
