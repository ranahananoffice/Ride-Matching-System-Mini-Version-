<?php

namespace App\Repositories\Repository\Auth;

use Exception;
use App\Models\Otp;
use App\Models\User;
use App\Traits\AuthTrait;
use App\Enums\OtpTypeEnum;
use App\Enums\UserStatusEnum;
use App\Models\UserAddresses;
use App\Services\FcmTokenService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Repositories\Interfaces\Auth\AuthInterface;

class AuthRepository implements AuthInterface
{
    /**
     * Send Otp
     *
     * @param $request
     * @return mixed
     * @throws \Exception
     */
    use AuthTrait;
    public function sendOtp($request)
    {
        try {
           return $this->sendOtpTrait($request);
        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * Logout
     *
     * @param $request
     * @return mixed
     * @throws \Exception
     */
    public function logout($request)
    {
        try {
            return $this->logoutTrait($request);
        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * Verify Otp
     *
     * @param $request
     * @return mixed
     */
    public function verifyOtp($request)
    {
        try {
            return $this->verifyOtpTrait($request);
        } catch (\Exception $e) {

            DB::rollBack();
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * Sign Up
     *
     * @param $request
     * @return mixed
     */
    public function signup($request)
    {
        try {
            DB::beginTransaction();

            $emailVerified = Otp::where('email', $request->email)
                ->where('otpType', OtpTypeEnum::SIGNUP_OTP)
                ->where('Verified', true)
                ->delete();

            if (!$emailVerified) {
                DB::rollBack();
                throw new \Exception('Please verify your email first.');
            }

            $user = User::create([
                'email' => $request->email,
                'firstName' => $request->firstName,
                'lastName' => $request->lastName,
                'phoneNumber' => $request->phoneNumber,
                'password' =>  Hash::make($request->password),
                'status' => UserStatusEnum::ACTIVE,
                'role' => $request->role,
            ]);

            // Handle FCM token addition
            (new FcmTokenService)->addFcmtoken($request, $user->id);

            // Firebase user creation
            $firebaseUser =$this->createFirebaseUser($request->email, $request->password);
            // Update user with Firebase UID
            $user->update(['uuid' => $firebaseUser->data->uid]);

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
     * Login
     *
     * @param $request
     * @return mixed
     */
    public function login($request)
    {
        try {
            return $this->loginTrait($request);
        }
        catch (\Exception $e)
        {
            DB::rollBack();
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * Reset Password
     *
     * @param $request
     * @return mixed
     */
    public function resetPassword($request)
    {
        try {
            return $this->resetPasswordTrait($request);
        }
        catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception($e->getMessage());
        }
    }
}
