<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CashDrawerSession;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CashDrawerController extends Controller
{
    // Get currently open cash drawer session — with real-time totals
    public function getActiveSession()
    {
        $session = CashDrawerSession::where('status', 'open')->first();

        if ($session) {
            $timeRange = [$session->waktu_buka, Carbon::now()];

            // Real-time Cash sales (physical drawer only)
            $cashSales = DB::table('pesanan')
                ->join('pembayaran', 'pesanan.id', '=', 'pembayaran.pesanan_id')
                ->where('pembayaran.metode_pembayaran', 'cash')
                ->where('pesanan.status_pembayaran', 'lunas')
                ->where('pesanan.sesi_laci_kasir_id', $session->id)
                ->sum(DB::raw('COALESCE(pesanan.total_akhir, pesanan.total_harga)'));

            // Real-time QRIS sales (goes to bank, NOT drawer)
            $qrisSales = DB::table('pesanan')
                ->join('pembayaran', 'pesanan.id', '=', 'pembayaran.pesanan_id')
                ->where('pembayaran.metode_pembayaran', 'midtrans')
                ->where('pesanan.status_pembayaran', 'lunas')
                ->where('pesanan.sesi_laci_kasir_id', $session->id)
                ->sum(DB::raw('COALESCE(pesanan.total_akhir, pesanan.total_harga)'));

            // Set live totals (not saved to DB — closeSession saves final values)
            $session->total_penjualan_tunai = (int) $cashSales;
            $session->total_penjualan_qris  = (int) $qrisSales;
            $session->total_penjualan       = (int) $cashSales + (int) $qrisSales;
            $session->estimasi_saldo_akhir  = $session->modal_awal + (int) $cashSales + $session->total_kas_masuk - $session->total_kas_keluar;
        }

        return response()->json([
            'success' => true,
            'session' => $session
        ]);
    }

    // Open a new session (Input float / modal awal)
    public function openSession(Request $request)
    {
        $validated = $request->validate([
            'nama_kasir'   => 'nullable|string',
            'modal_awal'   => 'required|integer|min:0',
        ]);

        // Check if there is already an open session
        $existing = CashDrawerSession::where('status', 'open')->first();
        if ($existing) {
            return response()->json([
                'success' => false,
                'message' => 'Masih ada sesi laci kasir yang aktif. Harap tutup sesi sebelumnya terlebih dahulu.'
            ], 400);
        }

        $cashierName = $validated['nama_kasir'] ?? 'Kasir';
        $user = \App\Models\User::where('name', $cashierName)->first();

        $session = CashDrawerSession::create([
            'user_id'               => $user ? $user->id : null,
            'nama_kasir'            => $cashierName,
            'modal_awal'            => $validated['modal_awal'],
            'total_penjualan_tunai' => 0,
            'total_penjualan_qris'  => 0,
            'total_penjualan'       => 0,
            'total_kas_masuk'       => 0,
            'total_kas_keluar'      => 0,
            'estimasi_saldo_akhir'  => $validated['modal_awal'],
            'status'                => 'open',
            'waktu_buka'            => Carbon::now()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Laci kasir berhasil dibuka dengan modal awal Rp ' . number_format($validated['modal_awal'], 0, ',', '.'),
            'session' => $session
        ]);
    }

    // Update total_penjualan_tunai when a cash payment is made
    public function addCashSale(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|integer|min:1',
        ]);

        $session = CashDrawerSession::where('status', 'open')->first();
        if (!$session) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada sesi kasir yang aktif.'
            ], 400);
        }

        $session->increment('total_penjualan_tunai', $validated['amount']);
        $session->recalculate();
        $session->refresh();

        return response()->json([
            'success' => true,
            'session' => $session
        ]);
    }

    /**
     * Close shift — properly separates Cash vs QRIS sales.
     */
    public function closeSession(Request $request)
    {
        $validated = $request->validate([
            'session_id'         => 'required|exists:sesi_laci_kasir,id',
            'saldo_akhir_aktual' => 'required|integer|min:0',
        ]);

        $session = CashDrawerSession::findOrFail($validated['session_id']);
        if ($session->status !== 'open') {
            return response()->json([
                'success' => false,
                'message' => 'Sesi laci kasir sudah ditutup sebelumnya.'
            ], 400);
        }

        $timeRange = [$session->waktu_buka, Carbon::now()];

        // ── Cash sales only (goes into physical drawer) ──────────────────────
        $cashSales = DB::table('pesanan')
            ->join('pembayaran', 'pesanan.id', '=', 'pembayaran.pesanan_id')
            ->where('pembayaran.metode_pembayaran', 'cash')
            ->where('pesanan.status_pembayaran', 'lunas')
            ->where('pesanan.sesi_laci_kasir_id', $session->id)
            ->select(DB::raw('SUM(COALESCE(pesanan.total_akhir, pesanan.total_harga)) as total'))
            ->first()->total ?? 0;

        // ── QRIS / Midtrans sales (goes to bank / e-wallet, NOT physical drawer) ──
        $qrisSales = DB::table('pesanan')
            ->join('pembayaran', 'pesanan.id', '=', 'pembayaran.pesanan_id')
            ->where('pembayaran.metode_pembayaran', 'midtrans')
            ->whereIn('pembayaran.status_pembayaran', ['success', 'settlement'])
            ->where('pesanan.status_pembayaran', 'lunas')
            ->where('pesanan.sesi_laci_kasir_id', $session->id)
            ->select(DB::raw('SUM(COALESCE(pesanan.total_akhir, pesanan.total_harga)) as total'))
            ->first()->total ?? 0;

        // ── Count transactions ───────────────────────────────────────────────
        $cashCount = DB::table('pesanan')
            ->join('pembayaran', 'pesanan.id', '=', 'pembayaran.pesanan_id')
            ->where('pembayaran.metode_pembayaran', 'cash')
            ->where('pesanan.status_pembayaran', 'lunas')
            ->where('pesanan.sesi_laci_kasir_id', $session->id)
            ->count();

        $qrisCount = DB::table('pesanan')
            ->join('pembayaran', 'pesanan.id', '=', 'pembayaran.pesanan_id')
            ->where('pembayaran.metode_pembayaran', 'midtrans')
            ->whereIn('pembayaran.status_pembayaran', ['success', 'settlement'])
            ->where('pesanan.status_pembayaran', 'lunas')
            ->where('pesanan.sesi_laci_kasir_id', $session->id)
            ->count();

        // ── Save session ─────────────────────────────────────────────────────
        $session->total_penjualan_tunai = (int) $cashSales;
        $session->total_penjualan_qris  = (int) $qrisSales;
        $session->total_penjualan       = (int) $cashSales + (int) $qrisSales;
        $session->recalculate(); // sets estimasi_saldo_akhir = modal_awal + total_penjualan_tunai + total_kas_masuk - total_kas_keluar

        $session->saldo_akhir_aktual  = $validated['saldo_akhir_aktual'];
        $session->selisih             = $validated['saldo_akhir_aktual'] - $session->estimasi_saldo_akhir;
        $session->status              = 'closed';
        $session->waktu_tutup         = Carbon::now();
        $session->save();

        return response()->json([
            'success' => true,
            'message' => 'Sesi laci kasir berhasil ditutup.',
            'session' => $session,
            'summary' => [
                'cash_transactions'  => $cashCount,
                'qris_transactions'  => $qrisCount,
                'total_cash_sales'   => (int) $cashSales,
                'total_qris_sales'   => (int) $qrisSales,
                'total_sales'        => (int) $cashSales + (int) $qrisSales,
                'expected_cash'      => $session->estimasi_saldo_akhir,
                'actual_cash'        => $validated['saldo_akhir_aktual'],
                'difference'         => $session->selisih,
            ]
        ]);
    }

    // Get all sessions for admin reports (ordered newest first)
    public function getSessionsHistory()
    {
        $sessions = CashDrawerSession::orderBy('id', 'desc')->get();

        foreach ($sessions as $session) {
            if ($session->status === 'open') {
                $timeRange = [$session->waktu_buka, Carbon::now()];

                // Real-time Cash sales (physical drawer only)
                $cashSales = DB::table('pesanan')
                    ->join('pembayaran', 'pesanan.id', '=', 'pembayaran.pesanan_id')
                    ->where('pembayaran.metode_pembayaran', 'cash')
                    ->where('pesanan.status_pembayaran', 'lunas')
                    ->where('pesanan.sesi_laci_kasir_id', $session->id)
                    ->sum(DB::raw('COALESCE(pesanan.total_akhir, pesanan.total_harga)'));

                // Real-time QRIS sales (goes to bank, NOT drawer)
                $qrisSales = DB::table('pesanan')
                    ->join('pembayaran', 'pesanan.id', '=', 'pembayaran.pesanan_id')
                    ->where('pembayaran.metode_pembayaran', 'midtrans')
                    ->where('pesanan.status_pembayaran', 'lunas')
                    ->where('pesanan.sesi_laci_kasir_id', $session->id)
                    ->sum(DB::raw('COALESCE(pesanan.total_akhir, pesanan.total_harga)'));

                $session->total_penjualan_tunai = (int) $cashSales;
                $session->total_penjualan_qris  = (int) $qrisSales;
                $session->total_penjualan       = (int) $cashSales + (int) $qrisSales;
                $session->estimasi_saldo_akhir  = $session->modal_awal + (int) $cashSales + $session->total_kas_masuk - $session->total_kas_keluar;
            }
        }

        return response()->json([
            'success'  => true,
            'sessions' => $sessions
        ]);
    }

    // Get shift summary with transaction detail for a specific session
    public function getSessionDetail(Request $request, $id)
    {
        $session = CashDrawerSession::findOrFail($id);

        $timeRange = [$session->waktu_buka, $session->waktu_tutup ?? Carbon::now()];

        $transactions = DB::table('pesanan')
            ->join('pembayaran', 'pesanan.id', '=', 'pembayaran.pesanan_id')
            ->whereIn('pesanan.status_pembayaran', ['lunas'])
            ->where('pesanan.sesi_laci_kasir_id', $session->id)
            ->select(
                'pesanan.id',
                'pesanan.nama_pelanggan',
                'pesanan.nomor_meja',
                'pesanan.jenis_pesanan',
                'pesanan.sumber_pesanan',
                'pesanan.total_akhir',
                'pesanan.total_harga',
                'pesanan.created_at',
                'pembayaran.metode_pembayaran',
                'pembayaran.status_pembayaran as pay_status'
            )
            ->orderBy('pesanan.created_at', 'desc')
            ->get();

        return response()->json([
            'success'      => true,
            'session'      => $session,
            'transactions' => $transactions,
        ]);
    }
}
