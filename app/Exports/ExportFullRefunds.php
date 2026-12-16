<?php

namespace App\Exports;

use App\Models\PaymentRequest;
use App\Models\RefundOrder;
use App\Repository\Facades\RefundOrderFacade;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Illuminate\Http\Request;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ExportFullRefunds implements FromCollection,WithHeadings,ShouldAutoSize
{
    // use Exportable;
    private $request;
    /**
    * @return \Illuminate\Support\Collection
    */
    public function __construct(Request $request)
    {
        $this->request = $request;
    }
    
    public function query()
    {
        // $RefundOrders = RefundOrder::index(['updated_at','client_number','total','refund_type','order_id','note'],[],[],0,$filter);
        $filter=$this->request->filter;
        // dd($filter);
        $RefundOrders = 
        RefundOrder::select(['updated_at','client_number','total','refund_type','order_id','note','checked_user_id'])
        ->when(isset($filter['checked']),function($q) use($filter){
            if ($filter['checked']) {
                $q->whereNotNull('checked_user_id');
            }else{
                $q->whereNull('checked_user_id');
            }
        })
        ->when(isset($filter['from_date']),function($q) use($filter){
            $q->where('created_at','>=',Carbon::create($filter['from_date']));
            // $q->where('updated_at','>=',Carbon::create($filter['from_date']));
        })
        ->when(isset($filter['to_date']),function($q) use($filter){
            $q->where('created_at','<=',Carbon::create($filter['to_date']));
        })
        ->when(isset($filter['refund_type']),function($q) use($filter){
            $q->where('refund_type',$filter['refund_type']);
        })
        ->latest()->map(function($RefundOrder){
            $RefundOrder->checked_user_id = $RefundOrder->checked_user_id?'Confirmed':'Not Confirmed';
            return $RefundOrder;
        });
        // ->each(function($RefundOrder) {
            // $RefundOrder->checked_user_id = $RefundOrder->checked_user_id?'Confirmed':'Not Confirmed';
        // });
        return $RefundOrders;
        // if($this->request->id){
        //     $paymentRequests = $paymentRequests->where('id', $this->request->id);
        // }
        
        // if($this->request->request_number){
        //     $paymentRequests = $paymentRequests->where('request_number','like', '%'.$this->request->request_number.'%');
        // }
        
        // if($this->request->payment_status){
        //     $paymentRequests = $paymentRequests->where('status', $this->request->payment_status);
        // }
        
        // if($this->request->full_name){
        //     $paymentRequests = $paymentRequests->where('full_name','like','%'.$this->request->full_name.'%');
        // }
        
        // if($this->request->mobile_number){
        //     $paymentRequests = $paymentRequests->where('mobile_number', 'like', '%'.$this->request->mobile_number.'%');
        // }
        
        // if($this->request->due_date){
        //     $paymentRequests = $paymentRequests->whereDate('due_date', Carbon::parse($this->request->due_date));
        // }
        
        // if($this->request->from_date && $this->request->from_date){
        //     $paymentRequests = $paymentRequests->whereBetween('created_at', [Carbon::parse($this->request->from_date),Carbon::parse($this->request->to_date)]);
        // }
        
        // if($this->request->updated_at){
        //     $paymentRequests = $paymentRequests->whereDate('updated_at', Carbon::parse($this->request->updated_at));
        // }
        
        // if($this->request->order_by_field){
        //     $paymentRequests = $paymentRequests->orderBy(
        //         $this->request->order_by_field, 
        //         $this->request->order_by_type?$this->request->order_by_type:'asc'
        //     );
        // }else{
        //     $paymentRequests = $paymentRequests->latest();
        // }
        
        // if($this->request->payment_method){
        //     $method = $this->request->payment_method;
        //     $field = '';
        //     if($method == 1){
        //         $field = 'knet';
        //     }
        //     elseif($method == 2){
        //         $field = 'knet-applepay';
        //     }elseif($method==3){
        //         $field = 'visa';
        //     }
        //     $paymentRequests = $paymentRequests->where('payment_method',$field);
        // }
        // dd($paymentRequests->get()->toArray());
        // return $RefundOrders;
    }
    public function collection(): Collection
{
    $filter=$this->request->filter;
    // dd($filter);
    $data=[];
    $RefundOrders = 
DB::table('refund_orders')
    ->select(['updated_at','client_number','total','refund_type','order_id','note','checked_user_id'])
    ->when(isset($filter['checked']),function($q) use($filter){
        if ($filter['checked']) {
            $q->whereNotNull('checked_user_id');
        }else{
            $q->whereNull('checked_user_id');
        }
    })
    ->when(isset($filter['from_date']),function($q) use($filter){
        $q->where('updated_at','>=',Carbon::create($filter['from_date']));
    })
    ->when(isset($filter['to_date']),function($q) use($filter){
        $q->where('updated_at','<=',Carbon::create($filter['to_date']));
    })
    ->when(isset($filter['refund_type']),function($q) use($filter){
        $q->where('refund_type',$filter['refund_type']);
    })
    ->latest()->get();

    foreach ($RefundOrders as $key => $RefundOrder) {
        array_push($data,[
            'updated_at' => $RefundOrder->updated_at,
            'client_number' => $RefundOrder->client_number,
            'total' => $RefundOrder->total,
            'refund_type' => $RefundOrder->refund_type,
            'status'=> $RefundOrder->checked_user_id?'Confirmed':'Not Confirmed',
            'order_id' => $RefundOrder->order_id,
            'note' => $RefundOrder->note,
        ]);
    }

    return collect($data);
}
    public function headings(): array
    {
        return [
            'Confirmed at',
            'Client Number',
            'Total',
            'Refund Type',
            'Status',
            'Order Number',
            'Note',
        ];
    }
}
