<?php
namespace App\Services;
use App\Models\FcmToken;
use App\Enums\DeviceTypeEnum;
use Illuminate\Support\Facades\DB;

class FcmTokenService
{
     public function addFcmtoken($request, $userId){
         $isAlreadyHaveDeviceIdentifier = FcmToken::where('deviceId', $request->deviceId)
             ->where('userId',$userId)->first();
         if (is_null($isAlreadyHaveDeviceIdentifier)) {
             DB::beginTransaction();
             $fcm = FcmToken::create([
                 'userId' => $userId,
                 'fcmToken' => $request->fcmToken,
                 'deviceId' => $request->deviceId,
                 'deviceType' => $request->deviceType,
                 'deviceName' => $request->deviceName,
             ]);
             DB::commit();
         }else{
             /* if user login with same device then update the token with old token  */
             $isAlreadyHaveDeviceIdentifier->update(array('fcmToken'=>$request->fcmToken));
         }
     }
    public function getUserFCMRegistrationToken(int $userId)
    {
        $FCMRegistrationTokens = FcmToken::select('fcmToken')->where('userId', $userId)->get()->toArray();
        return array_column($FCMRegistrationTokens, 'fcmToken');
    }
}
