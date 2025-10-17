<?php

namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    /**
     * Menampilkan semua item di keranjang user
     */
    public function index()
    {
        // eager load order_items and each product for display
        $orders = Order::where('user_id', Auth::id())
            ->where('status', 'cart')
            ->with('order_items.product')
            ->get();

        return response()->json($orders);
    }

    /**
     * Menambahkan produk ke keranjang
     */
    public function store(Request $request)
    {
        Log::info('OrderController@store invoked', [
            'user_id' => Auth::id(),
            'payload' => $request->all(),
            'access_header' => $request->header('X-Access-Key')
        ]);

        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1'
        ]);

    $product = Product::find($request->product_id);

        // Cek stok
        if ($product->stock < $request->quantity) {
            return response()->json(['message' => 'Stok tidak mencukupi'], 400);
        }

        // Ambil atau buat order dengan status 'cart' untuk user ini
        try {
            \DB::beginTransaction();

            $order = Order::firstOrCreate(
                ['user_id' => Auth::id(), 'status' => 'cart'],
                ['total' => 0]
            );

            // Tambah item ke tabel order_items
            $orderItem = \App\Models\OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'qty' => $request->quantity,
                'price' => $product->price,
            ]);

            // Update total di order (opsional)
            $order->total = $order->order_items()->sum(\DB::raw('qty * price'));
            $order->save();

            // Kurangi stok produk (opsional / sesuai kebutuhan)
            $product->stock -= $request->quantity;
            $product->save();

            \DB::commit();

            // Refresh to log ids and relations
            $order->refresh();
            $orderItem->refresh();

            Log::info('Order created', [
                'order_id' => $order->id,
                'order_item_id' => $orderItem->id,
                'order_total' => $order->total
            ]);

            return response()->json([
                'message' => 'Produk ditambahkan ke keranjang',
                'order_id' => $order->id ?? null
            ], 201);
        } catch (\Throwable $e) {
            \DB::rollBack();
            Log::error('Failed to add product to cart: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['message' => 'Gagal menambahkan produk ke keranjang'], 500);
        }
    }

    /**
     * Menghapus produk dari keranjang
     */
    public function destroy($id)
    {
        $order = Order::where('user_id', Auth::id())
            ->where('status', 'cart')
            ->findOrFail($id);

        $order->delete();

        return response()->json(['message' => 'Produk dihapus dari keranjang']);
    }
}
