<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Order;
use App\Models\OrderItem;
use App\Jobs\ProcessOrder;
use Exception;

class OrderController extends Controller
{
    public function store(Request $request)
    {

       
        $validated = $request->validate([
            'customer_name' => 'required|string',
            'items' => 'required|array|min:1',
            'items.*.product_name' => 'required|string',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0.01',
        ]);

        DB::beginTransaction();

        try {
            $total = collect($validated['items'])->sum(function ($item) {
                return $item['quantity'] * $item['price'];
            });

            $order = Order::create([
                'customer_name' => $validated['customer_name'],
                'total' => $total
            ]);

            foreach ($validated['items'] as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_name' => $item['product_name'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price']
                ]);
            }

            DB::commit();

         
            ProcessOrder::dispatch($order);

            return response()->json(['message' => 'Order placed successfully', 'order_id' => $order->id]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Order failed', 'message' => $e->getMessage()], 500);
        }
    }
}
