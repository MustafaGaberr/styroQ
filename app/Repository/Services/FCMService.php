<?php

namespace App\Repository\Services;

use \Illuminate\Support\Facades\Facade;
use App\Repository\Interfaces\FCMRepositoryInterface;

class FCMService extends Facade
{
    protected $FCMRepository;
    public function __construct(FCMRepositoryInterface $FCMRepository)
    {
        $this->FCMRepository = $FCMRepository;
    }
    
    public function sendNotification(array $data):void{
        $this->FCMRepository->sendNotification($data);
    }
   
}