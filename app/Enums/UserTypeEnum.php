<?php

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
* @method static static DRIVER()
* @method static static RIDER()
 */
final class UserTypeEnum extends Enum
{
    const DRIVER = 'DRIVER';
    const RIDER = 'RIDER';
}
