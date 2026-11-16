<?php

namespace App\Http\Controllers\API\Admin;

use App\Exports\ContactMessagesExport;
use App\Http\Controllers\Controller;
use App\Repository\Facades\ContactUsFacade;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\Cell;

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

    public function exportMessages()
    {
        $excel = Excel::getFacadeRoot();
        $previousBinder = Cell::getValueBinder();

        try {
            return $excel->download(new ContactMessagesExport(), 'data.xlsx', ExcelFormat::XLSX, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'private, no-store',
            ]);
        } finally {
            // Laravel Excel installs the custom binder globally while it writes the workbook.
            Cell::setValueBinder($previousBinder);
        }
    }
    
}
