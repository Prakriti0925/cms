<?php

declare(strict_types=1);

namespace App\Licensing\Enums;

enum LicenseState: string
{
    case Active = 'active';
    case Grace = 'grace';
    case Expired = 'expired';
    case Revoked = 'revoked';
}
