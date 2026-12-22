<?php

declare(strict_types=1);

namespace App\Enums;

enum AuditAction: string
{
    case UserSuspended = 'user_suspended';
    case UserActivated = 'user_activated';
    case SellerSuspended = 'seller_suspended';
    case SellerActivated = 'seller_activated';
    case ProductTakenDown = 'product_taken_down';
    case ReportResolved = 'report_resolved';
    case ReportDismissed = 'report_dismissed';
    case ReviewTakenDown = 'review_taken_down';
}
