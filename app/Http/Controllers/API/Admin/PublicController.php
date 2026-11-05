<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Repository\Facades\ContactUsFacade;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Spatie\SimpleExcel\SimpleExcelWriter;

class PublicController extends Controller
{
    public $successStatus = 200;
    
    public function home(Request $request)
    { 
        $success['users']=0;
        return response()->json(['success' => $success], $this->successStatus);
    }
    
    public function messages(Request $request)
    { 
        $success['messages']=ContactUsFacade::index($request->filter ?? []);
        return response()->json(['success' => $success], $this->successStatus);
    }

    public function exportMessages(Request $request)
    { 
        $writer = SimpleExcelWriter::streamDownload('data.xlsx','',
        function ($writer) {
            $options = $writer->getOptions();
            $options->DEFAULT_COLUMN_WIDTH=25; // set default width
            $options->DEFAULT_ROW_HEIGHT=15; // set default height
            
        })->addHeader(['Name','Phone','Email','Time (GMT)','Message']);
        
        $messages=DB::table('contact_us')->latest()->get();
        // dd($messages);
        foreach ($messages as $key => $message) {
            $writer->addRow([
                $message->name,
                $message->phone,
                $message->email,
                Carbon::create($message->created_at)->format('Y-m-d h:i A'),
                $message->message,
            ]);
        }
        return $writer->toBrowser(); 
       
    }
    
}
