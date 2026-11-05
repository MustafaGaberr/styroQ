<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log; 
use Illuminate\Support\Facades\File;

// use MongoDB\BSON\ObjectId;

/**
* Write code on Method
*
* @return response()
*/
if (! function_exists('StrTrim')) {
    function StrTrim($text,$from,$to=null)
    {
        if (str_contains($text, $from)) {
            $index = strpos($text, $from) + strlen($from);
            if ($to&&str_contains($text, $to)) {
                $index2 = strpos($text, $to)-$index;
                $str = substr($text, $index,$index2);
            }else{
                $str = substr($text, $index);
            }
            return $str;
        }
        return null;
    }
}

if (! function_exists('save_file')) {
    function save_file($file,$path,$file_name=null)
    {
        $path=(env('APP_ENV')=='local')?public_path($path):base_path($path);
        $name=$file_name?$file_name:time().rand(1111,9999);
        $fullName = $name.'.'.$file->getClientOriginalExtension();
        $file->move($path, $fullName);
        return $fullName;
    }
}

if (! function_exists('delete_file')) {
    function delete_file($path_file)
    {
        $path_file=(env('APP_ENV')=='local')?public_path($path_file):base_path($path_file);
        if(File::exists($path_file)){ File::delete($path_file); }
        return true;
    }
}

if (! function_exists('test_log')) {
    function test_log($message)
    {
        Log::stack(['single'])->info($message);
    }
}

if (! function_exists('setting')) {
    function getSetting($name)
    {
        $setting=DB::table('settings')->where('name',$name)->first();
        switch ($setting->type) {
            case 'bool': return ((int)$setting->value==1)?true:false; break;
            case 'int': return (int)$setting->value; break;
            default: return $setting->value; break;
        }
    }
}