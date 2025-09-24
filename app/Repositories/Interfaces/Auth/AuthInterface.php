<?php

namespace App\Repositories\Interfaces\Auth;

interface AuthInterface
{
    /**
     * Send Otp
     *
     * @param $request
     * @return mixed
     */
    public function sendOtp($request);

    /**
     * Logout
     *
     * @param $request
     * @return mixed
     */
    public function logout($request);


    /**
     * Verify Otp
     *
     * @param $request
     * @return mixed
     */
    public function verifyOtp($request);

    /**
     * Sign Up
     *
     * @param $request
     * @return mixed
     */
    public function signUp($request);

    /**
     * Login
     *
     * @param $request
     * @return mixed
     */
    public function login($request);

    /**
     * Reset Password
     *
     * @param $request
     * @return mixed
     */
    public function resetPassword($request);
}
