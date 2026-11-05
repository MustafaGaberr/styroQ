<?php

namespace App\Repository\Services;


use Illuminate\Support\Facades\Facade;
use App\Repository\Interfaces\UnitedSmsRepositoryInterface;

class UnitedSmsService extends Facade
{
    protected $UnitedSmsRepository;
    public function __construct(UnitedSmsRepositoryInterface $UnitedSmsRepository)
    {
        $this->UnitedSmsRepository = $UnitedSmsRepository;
    }
   


    public function getAllServices (string $search = null) {

        return $this->UnitedSmsRepository->getAllServices($search);
        
    }

}