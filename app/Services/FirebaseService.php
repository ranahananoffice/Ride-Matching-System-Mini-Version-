<?php

namespace App\Services;

use stdClass;
use Exception;
use Kreait\Firebase;
use App\Models\FcmToken;
use Kreait\Firebase\Factory;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Kreait\Firebase\Exception\MessagingException;

class FirebaseService
{
    public $factory, $auth;

    /**
     * Library :  composer require kreait/firebase-php
     * initiating Factory() class and also creatingAuth;
     *
     * @return null
     */
    public function __construct()
    {
        $this->factory = (new Factory())->withServiceAccount(config('firebase.credentials.file'));
        $this->auth = $this->factory->createAuth();
    }

    /**
     * Create a user account in firebase with email
     *
     * @param array $data
     * @return stdClass $created
     */
    public function createUserAccountWithEmail(array $data)
    {
        $created = new stdClass();
        try {
            if (!isset($data['email'])) {
                throw new Exception("The email is not provided.");
            }
            $createdUser = $this->auth->createUser([
                'email' => $data['email'],
                'password' => $data['password']
            ]);

            $created->data = $createdUser;
            $created->status = true;
        } catch (Exception $e) {

            $created->message = $e->getMessage();
            $created->status = false;
        }

        return $created;
    }

    /**
     * Validating user registeration tokens
     *
     * @param array $tokens
     * @return array $result
     */
    public function validateRegistrationTokens($tokens)
    {
        $messaging = $this->factory->createMessaging();
        $result = $messaging->validateRegistrationTokens($tokens);
        if (count($result['unknown']) > 0) {
            FcmToken::whereIn('token', $result['unknown'])->delete();
            Log::error('Unknown FCM tokens', ['tokens' => $result['unknown']]);
        }
        if (count($result['invalid']) > 0) {
            FcmToken::whereIn('token', $result['invalid'])->delete();
            Log::error('Invalid FCM tokens', ['tokens' => $result['invalid']]);
        }
        return $result['valid'];
    }

    /**
     * Get the remote configuaration value
     *
     * @param string $name
     * @return void $config
     */
    public function getRemoteConfigValue($name)
    {
        $remoteConfig = $this->factory->createRemoteConfig()->get();
        $config = json_decode(json_encode($remoteConfig->jsonSerialize()['parameters'][$name], true));

        return $config->defaultValue->value;
    }

    /**
     * Create a user account in firebase
     *
     * @param array $data
     * @return void $createUser
     */
    public function createUserAccount(array $data)
    {
        try {
            $createdUser = $this->auth->createUser([
                'email' => $data['email'],
                'password' => $data['password']
            ]);

            $createdUser['data'] = $createdUser;
            $createdUser['status'] = true;
        } catch (Firebase\Exception\FirebaseException $e) {
            $createdUser = new stdClass();
            $createdUser->message = $e->getMessage();
            $createdUser->status = false;
        }

        return $createdUser;
    }

    /**
     * @param $uid
     * @param $password
     *
     * @throws Firebase\Exception\AuthException
     * @throws Firebase\Exception\FirebaseException
     */
    public function updateUserPassword($uid, $password)
    {
        $this->auth->changeUserPassword($uid, $password);
    }

    /**
     * Get authenticate user token
     *
     * @param Uid|string $uid
     * @return token
     */
    public function getToken(string $uid): string
    {
        return (string)$this->auth->createCustomToken($uid);
    }

    /**
     * Delete firebase authenticated user
     *
     * @return boolean True,False
     */
    public function deleteFirebaseUser()
    {

        try {
            $users = $this->auth->listUsers();

            foreach ($users as $user) {
                /** @var \Kreait\Firebase\Auth\UserRecord $user */
                $this->auth->deleteUser($user->uid);
            }
        } catch (Firebase\Exception\FirebaseException $e) {
            return  false;
        }
    }

    /**
     * Delete multiple firebase authenticated users
     *
     * @param Uid|string $uid
     * @return boolean True,False
     */
    public function deleteMultiFirebaseUser(string $uid)
    {

        try {
            return (string) $this->auth->deleteUser($uid);
        } catch (Firebase\Exception\FirebaseException $e) {
            return  false;
        }
    }

    /**
     * Send push or cloud messages to multiple devices
     *
     * @param array $data
     * @return boolean True,False
     */
    public function cloudMessageToMultipleDevice($fcm, $data)
    {
        try {
            $messaging = $this->factory->createMessaging();
            $title = $data['title'] ?? null;
            $body = $data['body'] ?? null;
            $notificationType = $data['notificationType'] ?? null;
            $notificationDescription = $data['notificationDescription'] ?? null;

            $notification = Notification::create($title, $body, $notificationType, $notificationDescription);

            $message = CloudMessage::withTarget('token', $fcm)
                ->withNotification($notification)
                ->withDefaultSounds()
                ->withData($data['data'] ?? null);

            $messaging->send($message);
            Log::info('Firebase Notification', ['tokens' => $fcm, 'data' => $data['data']]);

            return true;
        } catch (Firebase\Exception\FirebaseException $e) {
            $data = [
                'Time' => gmdate("F j, Y, g:i a"),
                'Status Code' => $e->getCode(),
                'Message' => $e->getMessage(),
            ];
            Log::error('Firebase', $data);
            return false;
        }
    }

    /**
     * Send push or cloud messages to single devices
     *
     * @param array $data
     * @return boolean True,False
     */
    public function cloudMessageToSingleDevice($data)
    {
        try {

            $messaging = $this->factory->createMessaging();
            $title = $data['title'] ?? null;
            $body = $data['body'] ?? null;
            $imageUrl = $data['imageUrl'] ?? null;

            $notification = Notification::create($title, $body, $imageUrl);
            $tokenArray[0] = $data['FCMRegistrationToken'];

            try {
                $message = CloudMessage::withTarget('token', $tokenArray[0])
                    ->withNotification($notification)
                    ->withDefaultSounds()
                    ->withData($data['data']);
                $message = $messaging->send($message);
                Log::info('Firebase Notification', ['tokens' => $tokenArray[0], 'data' => $data['data']]);

                return true;
            } catch (Firebase\Exception\FirebaseException $e) {
                $data = [
                    'Time' => gmdate("F j, Y, g:i a"),
                    'Status Code' => $e->getCode(),
                    'Message' => $e->getMessage(),
                ];
                Log::error('Firebase', $data);
                return false;
            }

            Log::info('Firebase Notification', ['messageId' => $message, 'token' => $data['FCMRegistrationToken'], 'data' => $data['data']]);
        } catch (Firebase\Exception\FirebaseException $e) {

            if (env('FIREBASE_LOGGER') == false) {
                return false;
            }

            $data = [
                'Time' => gmdate("F j, Y, g:i a"),
                'Status Code' => $e->getCode(),
                'Message' => $e->getMessage(),
            ];

            Log::error('Firebase', $data);
            return false;
        }
    }

    public function specificDevice($data, $title, $token, $payloadData = null)
    {
        try {
            $messaging = $this->factory->createMessaging();

            $message = CloudMessage::withTarget('token', $token)
                ->withNotification(['title' => ucfirst($title), 'body' => $data])
                ->withData(['data' => json_encode($payloadData)])
                ->withDefaultSounds();

            $result = $messaging->send($message);
            Log::info('text', ['title' => $result, 'data' => $payloadData, 'message' => $message, 'body' => $data]);

            return true;
        } catch (Firebase\Exception\FirebaseException $e) {
            $data = [
                'Time' => gmdate("F j, Y, g:i a"),
                'Status Code' => $e->getCode(),
                'Message' => $e->getMessage(),
            ];
            Log::error('Firebase', $data);
            return false;
        }
    }

    /**
     * Send push notification to a All users device
     *
     * @param string $title
     * @return string $message
     */
    public function topicNotification($title, $message, $topic)
    {
        $messaging = $this->factory->createMessaging();

        $notification = Notification::create($title, $message);
        $payloadData = [
            'title' => $title,
            'message' => $message
        ];
        $message = CloudMessage::withTarget('topic', $topic)
            ->withNotification(['title' => ucfirst($title), 'body' => $message])
            ->withData(['data' => json_encode($payloadData)])
            ->withNotification($notification);

        try {
            $result = $messaging->send($message);
            Log::info('Notification From Admin', ['title' => $result, 'data' => $payloadData, 'message' => $message, 'topic' => $topic]);
            return true;
        } catch (MessagingException $e) {
            Log::error('Firebase Topic Notification Error', ['error' => $e->getMessage()]);
            return false;
        }
    }
}