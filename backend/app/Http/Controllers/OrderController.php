<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with('orderDetails.menu', 'payments')
            ->orderBy('created_at', 'desc');

        // Filter by order_source
        if ($request->has('order_source')) {
            $query->where('sumber_pesanan', $request->order_source);
        }

        // Filter by table_number
        if ($request->has('table_number')) {
            $query->where('nomor_meja', $request->table_number);
        }

        // Filter by serving_status
        if ($request->has('serving_status')) {
            $query->where('status_penyajian', $request->serving_status);
        }

        // Filter customer orders that are paid (for kasir queue)
        if ($request->has('customer_queue') && $request->customer_queue == 1) {
            $query->where('sumber_pesanan', 'customer')
                  ->where('status_pembayaran', 'lunas')
                  ->whereIn('status_penyajian', ['pending', 'preparing']);
        }

        $orders = $query->get();

        // Append payment method to each order
        $orders->each(function ($order) {
            if ($order->payments->isNotEmpty()) {
                $order->payment_method      = $order->payments->first()->metode_pembayaran;
                $order->payment_status_info = $order->payments->first();
            }
        });

        return response()->json([
            'success' => true,
            'data'    => $orders,
        ], 200);
    }

    public function store(Request $request)
    {
        try {
            Log::info('📍 Order Creation Request:', $request->all());

            $validated = $request->validate([
                'customer_name'    => 'nullable|string',
                'table_number'     => 'nullable|integer|min:1|max:99',
                'order_source'     => 'nullable|in:kasir,customer',
                'order_type'       => 'required|in:makan_tempat,bungkus',
                'total_harga'      => 'required|integer|min:0',
                'payment_status'   => 'required|in:pending,paid,void,refunded',
                'discount_percent' => 'nullable|integer|min:0|max:100',
                'discount_amount'  => 'nullable|integer|min:0',
                'final_amount'     => 'nullable|integer|min:0',
                'items'            => 'required|array|min:1',
                'items.*.menu_id'  => 'required|exists:menu,id',
                'items.*.jumlah'   => 'required|integer|min:1',
                'items.*.harga'    => 'required|integer|min:0',
                'items.*.notes'    => 'nullable|string',
            ]);

            Log::info('✓ Validation passed, items count:', ['count' => count($validated['items'])]);

            // Create order using transaction
            $order = DB::transaction(function () use ($validated) {
                $activeSession = \App\Models\CashDrawerSession::where('status', 'open')->first();

                $order = Order::create([
                    'sesi_laci_kasir_id' => $activeSession ? $activeSession->id : null,
                    'nama_pelanggan'    => $validated['customer_name'] ?? 'Walk-in Customer',
                    'nomor_meja'        => $validated['table_number'] ?? null,
                    'sumber_pesanan'    => $validated['order_source'] ?? 'kasir',
                    'status_penyajian'  => 'pending',
                    'jenis_pesanan'     => $validated['order_type'],
                    'total_harga'       => $validated['total_harga'],
                    'status_pembayaran' => $validated['payment_status'] === 'paid' ? 'lunas' : ($validated['payment_status'] === 'void' ? 'dicancel' : $validated['payment_status']),
                    'persen_diskon'     => $validated['discount_percent'] ?? 0,
                    'nominal_diskon'    => $validated['discount_amount'] ?? 0,
                    'total_akhir'       => $validated['final_amount'] ?? $validated['total_harga'],
                ]);

                Log::info('✓ Order created with ID:', ['id' => $order->id]);

                // Create order details for each item
                foreach ($validated['items'] as $item) {
                    Log::info('📝 Creating order detail:', $item);
                    OrderDetail::create([
                        'pesanan_id' => $order->id,
                        'menu_id'    => $item['menu_id'],
                        'jumlah'     => $item['jumlah'],
                        'subtotal'   => $item['jumlah'] * $item['harga'],
                        'catatan'    => $item['notes'] ?? null,
                    ]);
                }

                Log::info('✓ All order details created');

                // Trigger stock reduction if order is already paid on creation
                if ($order->status_pembayaran === 'lunas') {
                    $this->reduceMenuStock($order);
                }

                return $order;
            });

            return response()->json([
                'success' => true,
                'message' => 'Order created successfully',
                'data'    => $order->load('orderDetails.menu', 'payments'),
            ], 201);
        } catch (\Exception $e) {
            Log::error('❌ Order Creation Error: ' . $e->getMessage());
            Log::error('Stack trace:', ['trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to create order: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function show(Order $order)
    {
        $order->load('orderDetails.menu', 'payments');

        // Append payment method info to order for easier access
        if ($order->payments->isNotEmpty()) {
            $latestPayment            = $order->payments->first();
            $order->payment_method      = $latestPayment->metode_pembayaran;
            $order->payment_status_info = $latestPayment;
        }

        return response()->json([
            'success' => true,
            'data'    => $order,
        ], 200);
    }

    public function update(Request $request, Order $order)
    {
        $validated = $request->validate([
            'customer_name'    => 'sometimes|nullable|string',
            'table_number'     => 'sometimes|nullable|integer|min:1|max:99',
            'order_source'     => 'sometimes|in:kasir,customer',
            'order_type'       => 'sometimes|in:self,cashier,makan_tempat,bungkus',
            'total_harga'      => 'sometimes|integer|min:0',
            'payment_status'   => 'sometimes|in:pending,paid,void,refunded',
            'serving_status'   => 'sometimes|in:pending,preparing,ready,served',
            'discount_percent' => 'sometimes|nullable|integer|min:0|max:100',
            'discount_amount'  => 'sometimes|nullable|integer|min:0',
            'final_amount'     => 'sometimes|nullable|integer|min:0',
        ]);

        // Map request body to db columns
        $updateData = [];
        if (isset($validated['customer_name'])) $updateData['nama_pelanggan'] = $validated['customer_name'];
        if (isset($validated['table_number'])) $updateData['nomor_meja'] = $validated['table_number'];
        if (isset($validated['order_source'])) $updateData['sumber_pesanan'] = $validated['order_source'];
        if (isset($validated['order_type'])) $updateData['jenis_pesanan'] = $validated['order_type'];
        if (isset($validated['total_harga'])) $updateData['total_harga'] = $validated['total_harga'];
        if (isset($validated['payment_status'])) {
            $val = $validated['payment_status'];
            $updateData['status_pembayaran'] = $val === 'paid' ? 'lunas' : ($val === 'void' ? 'dicancel' : $val);
        }
        if (isset($validated['serving_status'])) $updateData['status_penyajian'] = $validated['serving_status'];
        if (isset($validated['discount_percent'])) $updateData['persen_diskon'] = $validated['discount_percent'];
        if (isset($validated['discount_amount'])) $updateData['nominal_diskon'] = $validated['discount_amount'];
        if (isset($validated['final_amount'])) $updateData['total_akhir'] = $validated['final_amount'];

        // Check if payment_status is being updated to 'paid'
        $wasPaymentStatusChanged = isset($updateData['status_pembayaran'])
            && $updateData['status_pembayaran'] === 'lunas'
            && $order->status_pembayaran !== 'lunas';

        $order->update($updateData);

        // Trigger stock reduction if payment status changed to paid
        if ($wasPaymentStatusChanged) {
            $this->reduceMenuStock($order);
        }

        return response()->json([
            'success' => true,
            'message' => 'Order updated successfully',
            'data'    => $order->load('orderDetails.menu', 'payments'),
        ], 200);
    }

    /**
     * Handle Void / Refund request
     */
    public function voidRefundOrder(Request $request, Order $order)
    {
        $validated = $request->validate([
            'pin'         => 'required|string',
            'void_reason' => 'required|string|min:3',
            'void_by'     => 'required|string',
            'action'      => 'required|in:void,refund',
        ]);

        // Authorization check (PIN 1234)
        if ($validated['pin'] !== '1234') {
            return response()->json([
                'success' => false,
                'message' => 'PIN supervisor tidak valid!'
            ], 403);
        }

        // Check if order is already voided / refunded
        if (in_array($order->status_pembayaran, ['dicancel', 'refunded'])) {
            return response()->json([
                'success' => false,
                'message' => 'Order sudah dibatalkan atau direfund sebelumnya.'
            ], 400);
        }

        $oldStatus = $order->status_pembayaran;

        DB::transaction(function () use ($order, $validated) {
            $newStatus = $validated['action'] === 'void' ? 'dicancel' : 'refunded';
            $order->update([
                'status_pembayaran' => $newStatus,
                'alasan_pembatalan' => $validated['void_reason'],
                'dibatalkan_oleh'   => $validated['void_by'],
                'waktu_dibatalkan'  => now(),
            ]);

            // If the order was previously paid, restore stock!
            $this->restoreMenuStock($order);

            // Also update any payments linked to this order to refunded/voided
            $order->payments()->update([
                'status_pembayaran' => $newStatus === 'dicancel' ? 'failed' : 'refunded'
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Pesanan berhasil ' . ($validated['action'] === 'void' ? 'di-void' : 'di-refund') . '.',
            'data'    => $order->load('orderDetails.menu', 'payments')
        ]);
    }

    /**
     * Reduce menu stock when payment is successful
     */
    private function reduceMenuStock(Order $order)
    {
        try {
            // Check if stock has already been reduced for this order
            $cacheKey = 'order_stock_reduced_' . $order->id;

            if (cache()->has($cacheKey)) {
                Log::info('Stock reduction already processed for order:', ['order_id' => $order->id]);
                return;
            }

            $orderDetails = $order->details()->get();
            Log::info('Reducing stock for order:', ['order_id' => $order->id, 'items_count' => count($orderDetails)]);

            $stockReduced = false;
            foreach ($orderDetails as $detail) {
                $menu = Menu::find($detail->menu_id);

                if ($menu) {
                    $oldStock    = $menu->stok;
                    $menu->stok  = max(0, $menu->stok - $detail->jumlah);
                    $menu->save();

                    Log::info('Menu stock reduced:', [
                        'menu_id'        => $menu->id,
                        'menu_name'      => $menu->nama_menu,
                        'quantity_bought' => $detail->jumlah,
                        'old_stock'      => $oldStock,
                        'new_stock'      => $menu->stok,
                    ]);

                    $stockReduced = true;
                } else {
                    Log::warning('Menu not found for order detail:', ['menu_id' => $detail->menu_id]);
                }
            }

            if ($stockReduced) {
                cache()->put($cacheKey, true, now()->addHours(24));
                Log::info('Stock reduction completed and cached for order:', ['order_id' => $order->id]);
            }
        } catch (\Exception $e) {
            Log::error('Error reducing menu stock: ' . $e->getMessage(), ['order_id' => $order->id]);
        }
    }

    /**
     * Restore menu stock when order is voided or refunded
     */
    private function restoreMenuStock(Order $order)
    {
        try {
            $orderDetails = $order->details()->get();
            Log::info('Restoring stock for order:', ['order_id' => $order->id, 'items_count' => count($orderDetails)]);

            foreach ($orderDetails as $detail) {
                $menu = Menu::find($detail->menu_id);

                if ($menu) {
                    $oldStock    = $menu->stok;
                    $menu->stok  = $menu->stok + $detail->jumlah;
                    $menu->save();

                    Log::info('Menu stock restored:', [
                        'menu_id'        => $menu->id,
                        'menu_name'      => $menu->nama_menu,
                        'quantity_restored' => $detail->jumlah,
                        'old_stock'      => $oldStock,
                        'new_stock'      => $menu->stok,
                    ]);
                }
            }

            // Remove reduction cache key so it could potentially be reduced again if needed
            cache()->forget('order_stock_reduced_' . $order->id);
        } catch (\Exception $e) {
            Log::error('Error restoring menu stock: ' . $e->getMessage(), ['order_id' => $order->id]);
        }
    }

    public function destroy(Order $order)
    {
        $order->delete();

        return response()->json([
            'success' => true,
            'message' => 'Order deleted successfully',
        ], 200);
    }
}
