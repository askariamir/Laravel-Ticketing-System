<?php

namespace App\Enums;

enum TicketStatus: string
{
    case PENDING_LEVEL_1 = 'pending_level_1';
    case PENDING_LEVEL_2 = 'pending_level_2';
    case REJECTED_LEVEL_1 = 'rejected_level_1';
    case REJECTED_LEVEL_2 = 'rejected_level_2';
    case APPROVED = 'approved';
    case DELIVERY_FAILED = 'delivery_failed';
    case DELIVERED = 'delivered';
}
