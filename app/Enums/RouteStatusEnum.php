<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static static OptionOne()
 * @method static static OptionTwo()
 * @method static static OptionThree()
 */
final class RouteStatusEnum extends Enum
{
    const ACTIVE = 'ACTIVE';
    const START = 'START';
    const END = 'END';
}
