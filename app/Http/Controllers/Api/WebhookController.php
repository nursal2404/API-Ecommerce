<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function handleMidtrans(Request $r) {
    $payload = $r->all();
    // ambil signature dari payload
    $signatureKey = $payload['signature_key'] ?? null;
    $orderId = $payload['order_id'] ?? null;
    $statusCode = $payload['status_code'] ?? null;
    $grossAmount = $payload['gross_amount'] ?? null;
    $serverKey = config('services.midtrans.server_key');

    // generate local signature (per docs Midtrans: SHA512(order_id + status_code + gross_amount + server_key))
    $localSignature = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

    if (!$signatureKey || $localSignature !== $signatureKey) {
        return response()->json(['message'=>'invalid signature'], 403);
    }

    // proses status transaksi
    $order = \App\Models\Order::where('midtrans_order_id', $orderId)->first();
    if (!$order) {
        return response()->json(['message'=>'order not found'], 404);
    }

    // contoh mapping: jika settlement / capture / success -> paid
    $transactionStatus = $payload['transaction_status'] ?? $payload['status_code'] ?? null;
    $fraudStatus = $payload['fraud_status'] ?? null;

    if ($transactionStatus === 'capture' || $transactionStatus === 'settlement' || $transactionStatus === 'success' || $statusCode == '200') {
        $order->status = 'paid';
    } elseif ($transactionStatus === 'deny' || $transactionStatus === 'cancel' || $transactionStatus === 'expire') {
        $order->status = 'cancelled';
    } else {
        $order->status = $transactionStatus ?? $order->status;
    }
    $order->save();

    // simpan payment log
    \App\Models\Payment::create([
        'order_id'=>$order->id,
        'payment_type'=>$payload['payment_type'] ?? null,
        'transaction_id'=>$payload['transaction_id'] ?? null,
        'status'=>$payload['transaction_status'] ?? null,
        'raw_response'=>json_encode($payload)
    ]);

    return response()->json(['message'=>'ok'],200);
}

}
