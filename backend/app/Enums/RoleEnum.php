<?php

namespace App\Enums;

enum RoleEnum: string
{
    case RESIDENT = 'resident';
    case ADMIN = 'admin';
    case SECURITY = 'security';
    case WORKER = 'worker';
}
