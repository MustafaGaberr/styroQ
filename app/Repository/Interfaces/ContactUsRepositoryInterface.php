<?php 

namespace App\Repository\Interfaces;

use App\Models\ContactUs;
use Illuminate\Http\Request;

interface ContactUsRepositoryInterface
{
    public function index(array $filter);
    public function create(Request $request):bool;
}