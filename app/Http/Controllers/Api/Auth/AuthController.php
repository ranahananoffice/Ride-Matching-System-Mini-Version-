<?php

namespace App\Http\Controllers\Api\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\LogoutRequest;
use App\Http\Requests\Auth\SignupRequest;
use App\Http\Requests\Auth\SendOtpRequest;
use App\Http\Resources\Auth\SignupResource;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Http\Requests\Auth\RestPasswordRequest;
use App\Repositories\Interfaces\Auth\AuthInterface;

class AuthController extends Controller
{

    /**
     * AuthController constructor.
     *
     * @param AuthInterface $authRepository
     */
    public function __construct(protected AuthInterface $authRepository) {}

    /**
     * Send OTP
     *
     * @param SendOtpRequest $request
     * @return JsonResponse
     */
    public function sendOtp(SendOtpRequest $request)
    {
        try {
            $this->authRepository->sendOtp($request);
            return response([], JsonResponse::HTTP_NO_CONTENT);
        } catch (\Exception $e) {
            return response()->json([
                'response' => [
                    'status' => false,
                    'message' => $e->getMessage(),
                ],
            ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    /**
     * Logout
     *
     * @param LogoutRequest $request
     * @return JsonResponse
     */
    public function logout(LogoutRequest $request)
    {
        try {
            $this->authRepository->logout($request);
            return response([], JsonResponse::HTTP_NO_CONTENT);
        } catch (\Exception $e) {
            return response()->json([
                'response' => [
                    'status' => false,
                    'message' => $e->getMessage(),
                ],
            ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    /**
     * Verify OTP
     *
     * @param VerifyOtpRequest $request
     * @return JsonResponse
     */
    public function verifyOtp(VerifyOtpRequest $request)
    {
        try {
            $this->authRepository->verifyOtp($request);
            return response([], JsonResponse::HTTP_NO_CONTENT);
        } catch (\Exception $e) {
            return response()->json([
                'response' => [
                    'status' => false,
                    'message' => $e->getMessage(),
                ],
            ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    /**
     * Signup
     *
     * @param SignupRequest $request
     * @return mixed
     */
    public function signup(SignupRequest $request)
    {
        try {
            $user = $this->authRepository->signup($request);
            return response()->json([
                'response' => [
                    'status' => true,
                    'data' => [
                        'auth' => new SignupResource($user),
                    ],
                ],
            ], JsonResponse::HTTP_OK);
        } catch (\Exception $e) {
            return response()->json([
                'response' => [
                    'status' => false,
                    'message' => $e->getMessage(),
                ],
            ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    /**
     * Login
     *
     * @param LoginRequest $request
     * @return mixed
     */
    public function login(LoginRequest $request)
    {
        try {
            $user = $this->authRepository->login($request);
            return response()->json([
                'response' => [
                    'status' => true,
                    'data' => [
                        'auth' => new SignupResource($user),
                    ],
                ],
            ], JsonResponse::HTTP_OK);
        } catch (\Exception $e) {
            return response()->json([
                'response' => [
                    'status' => false,
                    'message' => $e->getMessage(),
                ],
            ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    /**
     * Reset Password
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function resetPassword(RestPasswordRequest $request)
    {
        try {
            $this->authRepository->resetPassword($request);
            return response([], JsonResponse::HTTP_NO_CONTENT);
        } catch (\Exception $e) {
            return response()->json([
                'response' => [
                    'status' => false,
                    'message' => $e->getMessage(),
                ],
            ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
}
