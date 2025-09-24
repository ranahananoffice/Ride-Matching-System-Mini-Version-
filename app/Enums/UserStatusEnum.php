<?php

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static static ACTIVE()
 * @method static static BLOCK()
 * @method static static DEACTIVATE()
 * @method static static DELETE()
 */
final class UserStatusEnum extends Enum
{
    const ACTIVE = "ACTIVE";
    const INACTIVE = "INACTIVE";
}
