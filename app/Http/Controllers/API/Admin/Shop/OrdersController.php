<?php

namespace App\Http\Controllers\API\Admin\Shop;

use App\Http\Controllers\Controller;
use App\Models\Shop\{Order};
use App\Repository\Facades\ShopOrderFacade as OrderFacade;
use Illuminate\Http\Request;

class OrdersController extends Controller
{
    
    public function index(Request $request)
    { 
        $success['orders'] = OrderFacade::index($request->filter??[]);
        return response()->json(['success' => $success],200);
    }
  
    public function update(Request $request,Order $order)
    { 
        $request->validate([
            'status' => 'required|integer|in:0,1',
        ]);
        $success=OrderFacade::updateStatus($order,$request->status);
        return response()->json(['success' => $success],200);
    }
    
    public function destroy(Request $request, Order $order)
    { 
        $success=OrderFacade::destroy($order);
        return response()->json(['success' => $success],200);
    }
    
}
