<?php

declare(strict_types=1);

namespace App\Enums;

enum AuditSubject: string
{
    case User = 'user';
    case SellerProfile = 'seller_profile';
    case Product = 'product';
    case Report = 'report';
    case Review = 'review';
}
