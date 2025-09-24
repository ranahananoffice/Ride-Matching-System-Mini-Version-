<?php

declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static static SIGNUP_OTP()
 * @method static static FORGOT_PASSWORD_OTP()
 * @method static static OptionThree()
 */
final class OtpTypeEnum extends Enum
{
    const SIGNUP_OTP = "SIGNUP_OTP";
    const FORGOT_PASSWORD_OTP = "FORGOT_PASSWORD_OTP";
}
