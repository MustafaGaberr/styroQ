<?php

namespace App\Repository\Interfaces;

interface FCMRepositoryInterface {
    public function sendNotification(array $data):void;
}