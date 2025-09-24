<?php

namespace App\Http\Requests\Auth;

use App\Enums\UserTypeEnum;
use App\Enums\DeviceTypeEnum;
use Illuminate\Http\JsonResponse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class SignupRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => 'required|email|unique:users,email',
            'firstName' => 'required|string',
            'lastName' => 'required|string',
            'phoneNumber' => [
                          'required',
                          'regex:/^\+\d{10,15}$/',
                          'unique:users,phoneNumber',
                        ],
            'fcmToken' => 'required|string',
            'deviceName' => 'required|string',
            'deviceId' => 'required|string',
            'deviceType' => 'required|in:' . implode(',', DeviceTypeEnum::getValues()),
            'password' => [
                'required',
                'string',
                'min:8',
                'max:30',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,30}$/'
            ],
            'role' => 'required|in:' . implode(',', UserTypeEnum::getValues()),
        ];
    }

    /**
     * Handle a failed validation attempt.
     *
     * @param Validator $validator
     */
    public function failedValidation(Validator $validator)
    {
        $errorMessages = implode(' | ', $validator->errors()->all());

        throw new HttpResponseException(
            response()->json([
                'response' => [
                    'status' => false,
                    'message' => $errorMessages
                ]
            ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY)
        );
    }
}
