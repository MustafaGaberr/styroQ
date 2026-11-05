<?php 

namespace App\Repository\Interfaces;

interface UnitedSmsRepositoryInterface
{
    public function getAllServices(string $search = null);
}