<?php

namespace App\Repository;

use App\Models\Message;
use App\Repository\Interfaces\FCMRepositoryInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Google\Client;
use Exception;
class FCMRepository implements FCMRepositoryInterface
{
    /**
    * @var Model
    */
    protected $FCM_Project_ID;
    protected $FCM_Config_File;
    
    /**
    * BaseRepository constructor.
    *
    * @param Model $model
    */
    public function __construct(){
        $this->FCM_Project_ID = env('FCM_Project_ID');
        $this->FCM_Config_File = env('FCM_Config_File');
    }
    
    
    public function sendNotification(array $data):void{
        $accessToken = $this->getAccessToken();
        $this->sendMessage($accessToken, $this->FCM_Project_ID , $data);
    }

    private function getAccessToken() {
        $client = new Client();
        $client->setAuthConfig(public_path($this->FCM_Config_File));
        $client->addScope('https://www.googleapis.com/auth/firebase.messaging');
        $client->useApplicationDefaultCredentials();
        $token = $client->fetchAccessTokenWithAssertion();
        return $token['access_token'];
    }

    private function sendMessage($accessToken, $projectId, $message) {
        $url = "https://fcm.googleapis.com/v1/projects/$projectId/messages:send";
        $headers = [
            "Authorization: Bearer $accessToken",
            'Content-Type: application/json',
        ];
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['message' => $message]));
        $response = curl_exec($ch);
        if ($response === false) {
            throw new Exception('Curl error: ' . curl_error($ch));
        }
        curl_close($ch);
        return json_decode($response, true);
    }
}