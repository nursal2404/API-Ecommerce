<?php

namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Transaction;
use Illuminate\Support\Facades\Auth;
use Midtrans\Config;
use Midtrans\Snap;

class CheckoutController extends Controller
{
    public function __construct()
    {
        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = false;
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    public function checkout()
    {
        $orders = Order::where('user_id', Auth::id())
            ->where('status', 'cart')
            ->with('product')
            ->get();

        if ($orders->isEmpty()) {
            return response()->json(['message' => 'Keranjang kosong'], 400);
        }

        $total = $orders->sum(fn($item) => $item->product->price * $item->quantity);

        $transaction = Transaction::create([
            'user_id' => Auth::id(),
            'total_price' => $total,
            'status' => 'pending',
        ]);

        $itemDetails = $orders->map(fn($item) => [
            'id' => $item->product->id,
            'price' => $item->product->price,
            'quantity' => $item->quantity,
            'name' => $item->product->name,
        ])->toArray();

        $params = [
            'transaction_details' => [
                'order_id' => 'TRX-' . $transaction->id . '-' . time(),
                'gross_amount' => $total,
            ],
            'customer_details' => [
                'name' => Auth::user()->name,
                'email' => Auth::user()->email,
            ],
            'item_details' => $itemDetails
        ];

        $snapToken = Snap::getSnapToken($params);
        $transaction->update([
            'order_number' => $params['transaction_details']['order_id'],
            'snap_token' => $snapToken
        ]);

        // Ubah semua item di keranjang jadi "checkout"
        foreach ($orders as $order) {
            $order->update(['status' => 'checkout']);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Transaksi dibuat',
            'order_id' => $transaction->order_number,
            'payment_url' => "https://app.sandbox.midtrans.com/snap/v2/vtweb/" . $snapToken
        ]);
    }
}
