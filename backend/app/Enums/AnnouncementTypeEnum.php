<?php

namespace App\Enums;

enum AnnouncementTypeEnum: string
{
    case NOTICE = 'notice';
    case EVENT = 'event';
    case POLL = 'poll';
    case MAINTENANCE_REMINDER = 'maintenance_reminder';
}
