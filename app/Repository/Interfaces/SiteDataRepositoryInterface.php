<?php 

namespace App\Repository\Interfaces;

use App\Models\SiteData;
use Illuminate\Http\Request;

interface SiteDataRepositoryInterface
{
    public function index(array $filter);
    public function update(Request $request,SiteData $siteData);
}