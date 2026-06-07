<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Menu;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Snap;

class PaymentController extends Controller
{
    public function __construct()
    {
        // Set Midtrans configuration
        Config::$serverKey = env('MIDTRANS_SERVER_KEY', 'SB-Mid-server-YOUR_SERVER_KEY');
        Config::$clientKey = env('MIDTRANS_CLIENT_KEY', 'SB-Mid-client-hlVuDtDVGr8K3FeK');
        Config::$isProduction = env('MIDTRANS_IS_PRODUCTION', false);
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }
    public function index()
    {
        $payments = Payment::with('order')
            ->orderBy('created_at', 'desc')
            ->get();
        
        return response()->json([
            'success' => true,
            'data' => $payments,
        ], 200);
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'order_id' => 'required|exists:pesanan,id',
                'payment_method' => 'required|in:cash,midtrans',
                'transaction_id' => 'nullable|string',
                'payment_type' => 'nullable|string',
                'gross_amount' => 'nullable|integer|min:0',
                'payment_status' => 'required|in:pending,success,failed,settlement',
                'payment_time' => 'nullable|string',
            ]);

            // Map variables
            $paymentData = [
                'pesanan_id' => $validated['order_id'],
                'metode_pembayaran' => $validated['payment_method'],
                'transaksi_id' => $validated['transaction_id'],
                'jenis_pembayaran' => $validated['payment_type'],
                'jumlah_kotor' => $validated['gross_amount'],
                'status_pembayaran' => $validated['payment_status'],
                'waktu_pembayaran' => $validated['payment_time'],
            ];

            $payment = Payment::create($paymentData);

            return response()->json([
                'success' => true,
                'message' => 'Payment created successfully',
                'data' => $payment->load('order'),
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Payment Validation Error:', $e->errors());
            Log::error('Request data:', $request->all());
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
                'debug_request' => $request->all(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Payment Store Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to create payment: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function show(Payment $payment)
    {
        return response()->json($payment->load('order'), 200);
    }

    public function update(Request $request, Payment $payment)
    {
        $validated = $request->validate([
            'order_id' => 'sometimes|exists:pesanan,id',
            'payment_method' => 'sometimes|in:cash,midtrans',
            'transaction_id' => 'nullable|string',
            'payment_type' => 'nullable|string',
            'gross_amount' => 'nullable|integer|min:0',
            'payment_status' => 'sometimes|in:pending,success,failed,settlement',
            'payment_time' => 'nullable|string',
        ]);

        $updateData = [];
        if (isset($validated['order_id'])) $updateData['pesanan_id'] = $validated['order_id'];
        if (isset($validated['payment_method'])) $updateData['metode_pembayaran'] = $validated['payment_method'];
        if (isset($validated['transaction_id'])) $updateData['transaksi_id'] = $validated['transaction_id'];
        if (isset($validated['payment_type'])) $updateData['jenis_pembayaran'] = $validated['payment_type'];
        if (isset($validated['gross_amount'])) $updateData['jumlah_kotor'] = $validated['gross_amount'];
        if (isset($validated['payment_status'])) $updateData['status_pembayaran'] = $validated['payment_status'];
        if (isset($validated['payment_time'])) $updateData['waktu_pembayaran'] = $validated['payment_time'];

        $payment->update($updateData);

        return response()->json([
            'success' => true,
            'message' => 'Payment updated successfully',
            'data' => $payment->load('order'),
        ], 200);
    }

    public function destroy(Payment $payment)
    {
        $payment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Payment deleted successfully',
        ], 200);
    }

    public function generateToken(Request $request)
    {
        try {
            $validated = $request->validate([
                'amount' => 'required|integer|min:1',
                'order_id' => 'required|string',
                'customer_name' => 'required|string',
                'customer_email' => 'required|email',
                'customer_phone' => 'nullable|string',
                'items' => 'required|array|min:1',
            ]);

            // Generate unique transaction ID
            $transaction_id = 'TRX-' . time() . '-' . rand(1000, 9999);

            // Prepare transaction parameters
            $params = array(
                'transaction_details' => array(
                    'order_id' => $transaction_id,
                    'gross_amount' => $validated['amount'],
                ),
                'customer_details' => array(
                    'first_name' => $validated['customer_name'],
                    'email' => $validated['customer_email'],
                    'phone' => $validated['customer_phone'] ?? '',
                ),
                'items' => $validated['items'],
            );

            // Generate Snap Token
            $snapToken = Snap::getSnapToken($params);

            // Parse database order_id from CUST-{orderId}-{timestamp}
            $parts = explode('-', $validated['order_id']);
            $db_order_id = isset($parts[1]) ? (int)$parts[1] : null;

            if ($db_order_id) {
                $order = Order::find($db_order_id);
                if ($order) {
                    // Check if payment already exists for this transaction, otherwise create
                    Payment::updateOrCreate(
                        ['transaksi_id' => $transaction_id],
                        [
                            'pesanan_id' => $db_order_id,
                            'metode_pembayaran' => 'midtrans',
                            'jenis_pembayaran' => 'qris',
                            'jumlah_kotor' => $validated['amount'],
                            'status_pembayaran' => 'pending',
                        ]
                    );

                    // Ensure order payment status is set to pending
                    $order->update([
                        'status_pembayaran' => 'pending'
                    ]);
                }
            }

            return response()->json([
                'success' => true,
                'snap_token' => $snapToken,
                'transaction_id' => $transaction_id,
            ], 200);
        } catch (\Exception $e) {
            \Log::error('Midtrans Token Generation Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate payment token: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function handleNotification(Request $request)
    {
        try {
            $notif = $request->getContent();
            $notif = json_decode($notif);

            \Log::info('Midtrans Notification Received:', (array) $notif);

            // Get transaction status from Midtrans
            $transaction = \Midtrans\Transaction::status($notif->order_id);

            \Log::info('Transaction Status:', [
                'order_id' => $notif->order_id,
                'transaction_status' => $transaction->transaction_status,
                'fraud_status' => $transaction->fraud_status ?? null,
            ]);

            // Map Midtrans status to our payment status
            $paymentStatus = 'pending';
            $orderStatus = 'pending';

            if ($transaction->transaction_status == 'capture') {
                if ($transaction->fraud_status == 'accept') {
                    $paymentStatus = 'settlement';
                    $orderStatus = 'lunas';
                } else if ($transaction->fraud_status == 'challenge') {
                    $paymentStatus = 'challenge';
                    $orderStatus = 'pending';
                }
            } else if ($transaction->transaction_status == 'settlement') {
                $paymentStatus = 'settlement';
                $orderStatus = 'lunas';
            } else if ($transaction->transaction_status == 'pending') {
                $paymentStatus = 'pending';
                $orderStatus = 'pending';
            } else if ($transaction->transaction_status == 'deny') {
                $paymentStatus = 'denied';
                $orderStatus = 'pending';
            } else if ($transaction->transaction_status == 'expire') {
                $paymentStatus = 'expired';
                $orderStatus = 'pending';
            } else if ($transaction->transaction_status == 'cancel') {
                $paymentStatus = 'cancelled';
                $orderStatus = 'pending';
            }

            // Find and update payment record
            $payment = Payment::where('transaksi_id', $notif->order_id)->first();
            
            if ($payment) {
                $payment->update([
                    'status_pembayaran' => $paymentStatus,
                    'waktu_pembayaran' => now(),
                ]);

                // Update related order status
                if ($payment->order) {
                    $payment->order->update([
                        'status_pembayaran' => $orderStatus,
                    ]);
                    
                    // Reduce menu stock when payment is successful
                    if ($orderStatus === 'lunas') {
                        $this->reduceMenuStock($payment->order);
                    }
                    
                    \Log::info('Order Updated:', [
                        'order_id' => $payment->order->id,
                        'payment_status' => $orderStatus,
                    ]);
                }
            } else {
                \Log::warning('Payment record not found for transaction:', ['order_id' => $notif->order_id]);
            }

            return response()->json(['status' => 'ok'], 200);
        } catch (\Exception $e) {
            \Log::error('Midtrans Notification Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['status' => 'error'], 500);
        }
    }

    // New endpoint: Get payment status (to sync frontend)
    public function checkPaymentStatus(int $orderId): JsonResponse
    {
        try {
            $payment = Payment::where('pesanan_id', $orderId)->first();
            
            if (!$payment) {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment not found',
                ], 404);
            }

            // Try to get latest status from Midtrans
            try {
                $transaction = \Midtrans\Transaction::status($payment->transaksi_id);
                
                // Map status
                $paymentStatus = 'pending';
                $orderStatus = 'pending';

                if ($transaction->transaction_status == 'settlement' || 
                    ($transaction->transaction_status == 'capture' && $transaction->fraud_status == 'accept')) {
                    $paymentStatus = 'settlement';
                    $orderStatus = 'lunas';
                } else if ($transaction->transaction_status == 'expire') {
                    $paymentStatus = 'expired';
                } else if ($transaction->transaction_status == 'deny') {
                    $paymentStatus = 'denied';
                }

                // Update if status changed
                if ($payment->status_pembayaran !== $paymentStatus) {
                    $payment->update(['status_pembayaran' => $paymentStatus]);
                    if ($payment->order) {
                        $payment->order->update(['status_pembayaran' => $orderStatus]);
                        
                        // Reduce menu stock when payment becomes successful
                        if ($orderStatus === 'lunas') {
                            $this->reduceMenuStock($payment->order);
                        }
                    }
                }
            } catch (\Exception $e) {
                \Log::warning('Could not fetch from Midtrans: ' . $e->getMessage());
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'payment_status' => $payment->status_pembayaran,
                    'transaction_id' => $payment->transaksi_id,
                    'gross_amount' => $payment->jumlah_kotor,
                    'payment_time' => $payment->waktu_pembayaran,
                    'order_status' => $payment->order->status_pembayaran ?? 'pending',
                ],
            ], 200);
        } catch (\Exception $e) {
            \Log::error('Check Payment Status Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to check payment status: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Reduce menu stock when payment is successful
     */
    private function reduceMenuStock(Order $order)
    {
        try {
            // Check if stock has already been reduced for this order
            $orderDetails = $order->details()->get();
            
            // Use a flag to track if we've already reduced stock
            // Check if any detail has a special attribute or use order's cache
            $cacheKey = 'order_stock_reduced_' . $order->id;
            
            if (cache()->has($cacheKey)) {
                Log::info('Stock reduction already processed for order:', ['order_id' => $order->id]);
                return;
            }
            
            Log::info('Reducing stock for order:', ['order_id' => $order->id, 'items_count' => count($orderDetails)]);

            $stockReduced = false;
            foreach ($orderDetails as $detail) {
                // Find the menu and reduce its stock
                $menu = Menu::find($detail->menu_id);
                
                if ($menu) {
                    $oldStock = $menu->stok;
                    $menu->stok = max(0, $menu->stok - $detail->jumlah); // Prevent negative stock
                    $menu->save();
                    
                    Log::info('Menu stock reduced:', [
                        'menu_id' => $menu->id,
                        'menu_name' => $menu->nama_menu,
                        'quantity_bought' => $detail->jumlah,
                        'old_stock' => $oldStock,
                        'new_stock' => $menu->stok,
                    ]);
                    
                    $stockReduced = true;
                } else {
                    Log::warning('Menu not found for order detail:', ['menu_id' => $detail->menu_id]);
                }
            }

            // Mark this order as having had its stock reduced
            if ($stockReduced) {
                cache()->put($cacheKey, true, now()->addHours(24));
                Log::info('Stock reduction completed and cached for order:', ['order_id' => $order->id]);
            }
        } catch (\Exception $e) {
            Log::error('Error reducing menu stock: ' . $e->getMessage(), ['order_id' => $order->id]);
        }
    }
}
