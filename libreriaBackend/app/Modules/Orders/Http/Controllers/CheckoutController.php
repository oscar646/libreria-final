<?php

namespace App\Modules\Orders\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CheckoutController extends Controller
{
    public function price(Request $r){
        $data = $r->validate([
            'items'=>'required|array|min:1',
            'items.*.product_id'=>'required|exists:products,id',
            'items.*.quantity'=>'required|integer|min:1'
        ]);
        $subtotal = 0;
        $lines = [];
        foreach($data['items'] as $it){
            $p = Product::find($it['product_id']);
            $lineTotal = $p->price * $it['quantity'];
            $subtotal += $lineTotal;
            $lines[] = ['product'=>$p,'quantity'=>$it['quantity'],'unit_price'=>$p->price,'line_total'=>$lineTotal];
        }
        return ['items'=>$lines,'subtotal'=>$subtotal,'shipping'=>0,'total'=>$subtotal];
    }

    public function checkout(Request $r){
        $user = $r->user();
        $data = $r->validate([
            'items'=>'required|array|min:1',
            'items.*.product_id'=>'required|exists:products,id',
            'items.*.quantity'=>'required|integer|min:1'
        ]);
        return DB::transaction(function() use($user,$data){
            $total=0; $prepared=[];
            foreach($data['items'] as $it){
                $p = Product::lockForUpdate()->find($it['product_id']);
                if($p->stock < $it['quantity']) abort(422, "Stock insuficiente para {$p->name}");
                $total += $p->price * $it['quantity'];
                $prepared[] = ['product'=>$p,'qty'=>$it['quantity']];
            }
            $order = Order::create(['user_id'=>$user->id,'total_amount'=>$total,'status'=>'pending']);
            foreach($prepared as $it){
                OrderItem::create([
                    'order_id'=>$order->id,
                    'product_id'=>$it['product']->id,
                    'quantity'=>$it['qty'],
                    'unit_price'=>$it['product']->price
                ]);
                $it['product']->decrement('stock', $it['qty']);
            }
            return $order->load('items.product');
        });
    }

    public function myOrders(Request $r){
        return Order::with('items.product')->where('user_id',$r->user()->id)->orderByDesc('id')->get();
    }
}
