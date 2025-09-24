<?php

namespace App\Traits;

use Exception;
use App\Models\Otp;
use App\Models\User;
use App\Mail\OtpMail;
use App\Models\FcmToken;
use App\Enums\OtpTypeEnum;
use App\Enums\UserStatusEnum;
use App\Models\Configuration;
use App\Services\FcmTokenService;
use App\Services\FirebaseService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

trait AuthTrait
{
    /**
     * Handle user login logic.
     *
     * @param  mixed  $request
     * @return User
     * @throws \Exception
     */
    public function loginTrait($request)
    {
        try {
            DB::beginTransaction();

            $user = User::where('email', $request->email)
                ->where('status', UserStatusEnum::ACTIVE)
                ->first();

            if (! $user || ! Hash::check($request->password, $user->password)) {
                throw new \Exception('Invalid credentials.');
            }

            // Handle FCM token addition
            (new FcmTokenService)->addFcmtoken($request, $user->id);

            DB::commit();
            $token = $user->createToken($request->deviceId)->plainTextToken;
            $user->setAttribute('jwtToken', $token);

            return $user;
        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * Handle user password reset logic.
     *
     * @param  mixed  $request
     * @return bool
     * @throws \Exception
     */
    public function resetPasswordTrait($request)
    {
        try {
            DB::beginTransaction();

            $emailVerified = Otp::where('email', $request->email)
                ->where('otpType', OtpTypeEnum::FORGOT_PASSWORD_OTP)
                ->where('Verified', true)
                ->delete();

            if (!$emailVerified) {
                DB::rollBack();
                throw new \Exception('Please verify your email first.');
            }

            $user = User::where('email', $request->email)->first();

            if (!$user) {
                throw new \Exception('Email not found.');
            }


            // Check if new password is the same as the current password
            if (Hash::check($request->newPassword, $user->password)) {
                throw new \Exception('New password should be different from the previous password.');
            }

            $user->password = Hash::make($request->newPassword);
            $user->save();

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * Handle user verifyOtp logic.
     *
     * @param  mixed  $request
     * @return User
     * @throws \Exception
     */
    public function verifyOtpTrait($request)
    {
        try {
            DB::beginTransaction();
            $email = $request->email;
            $otpType = $request->otpType;
            $otpCode = $request->otp;
            $otp = Otp::where('email', $email)->where('otpType', $otpType)->where('code', $otpCode)->first();

            if (!$otp) {
                throw new \Exception('Invalid OTP. Please try again.');
            }

            if ($otp->verified) {
                throw new \Exception('OTP has already been used.');
            }

            $otp->verified = true;

            if (!$otp->save()) {
                DB::rollBack();
                throw new \Exception('Failed to verify OTP. Please try again.');
            }

            DB::commit();
            return true;
        } catch (\Exception $e) {

            DB::rollBack();
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * Handle user sendOtp logic.
     *
     * @param  mixed  $request
     * @return User
     * @throws \Exception
     */
    public function sendOtpTrait($request)
    {
        try {
            DB::beginTransaction();
            $email = $request->email;
            $otpType = $request->otpType;

            if ($otpType === OtpTypeEnum::FORGOT_PASSWORD_OTP) {
                $user = User::where('email', $email)->first();
                if (!$user) {
                    throw new \Exception('Email not found.');
                }
            }

            if ($otpType === OtpTypeEnum::SIGNUP_OTP) {
                $user = User::where('email', $email)->first();
                if ($user) {
                    throw new \Exception('Email already registered.');
                }
            }

            $otpCode = (App::environment(['local']) || App::environment(['staging']) || App::environment(['acceptance']) || App::environment(['production'])) ? 11111 : rand(10000, 99999);

            $otpRecord = Otp::where('email', $email)
                ->where('otpType', $otpType)
                ->first();

            if ($otpRecord) {
                $otpRecord->update(['otp' => $otpCode, 'verified' => false]);
            } else {
                Otp::create([
                    'email' => $email,
                    'code' => $otpCode,
                    'otpType' => $otpType,
                    'verified' => false,
                ]);
            }

            $isEmailEnabled = Configuration::where('name', 'IS_Email_ENABLED')->first();

            if ($isEmailEnabled) {
                $gmailEnabled = $isEmailEnabled->value == 1;
                if ($gmailEnabled) {
                    Mail::to($email)->send(new OtpMail($otpCode));
                }
            }

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * Handle user logout logic.
     *
     * @param  mixed  $request
     * @return User
     * @throws \Exception
     */
    public function logoutTrait($request)
    {
        try {
            DB::beginTransaction();
            $deviceIdentifier = $request->input('deviceId');

            $currentToken = $request->user()->currentAccessToken();
            if ($currentToken->name === $deviceIdentifier) {
                $currentToken->delete();
                $fcmToken = FcmToken::where('deviceId', $deviceIdentifier)->first();
                if ($fcmToken) {
                    $fcmToken->delete();
                }
            }
            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * Handle user createFirebaseUser logic.
     *
     * @param  mixed  $email
     * @param  mixed  $password
     * @return User
     * @throws \Exception
     */
    public function createFirebaseUser($email, $password)
    {
        $firebase = new FirebaseService();
        $firebaseUser = null;
        $existingUser = null;

        try {
            $existingUser = $firebase->auth->getUserByEmail($email);
        } catch (Exception $e) {
            // Ignore exception if user is not found
        }

        // Delete existing Firebase user if found
        if ($existingUser) {
            $firebase->auth->deleteUser($existingUser->uid);
        }

        // Create a new Firebase user account
        $firebaseUser = $firebase->createUserAccountWithEmail([
            'email' => $email,
            'password' => $password,
        ]);

        // Check if Firebase user creation was successful
        if (!$firebaseUser || !isset($firebaseUser->status) || !$firebaseUser->status) {
            DB::rollBack();
            throw new Exception($firebaseUser ? $firebaseUser->message : 'User creation failed. Please try again.');
        }

        return $firebaseUser;
    }
}
