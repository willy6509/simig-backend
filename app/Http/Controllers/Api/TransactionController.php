<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Exception;

class TransactionController extends Controller
{
    /**
     * GET /transactions
     * Status: 200 OK
     */
    public function index(Request $request)
    {
        $type = $request->query('type'); // Filter ?type=IN atau ?type=OUT

        // Query dengan Eager Loading (user & product) agar hemat query
        $transactions = Transaction::with(['product', 'user'])
            ->when($type, fn($q) => $q->where('type', $type))
            ->latest('date')
            ->paginate(10);

        // Standarisasi: Bungkus hasil pagination dalam 'data'
        return response()->json([
            'message' => 'Data transaksi berhasil diambil',
            'data'    => $transactions
        ], 200);
    }

    /**
     * POST /transactions
     * Status: 201 Created (Sukses) / 400 Bad Request (Stok Kurang) / 500 Error
     */
    public function store(Request $request)
    {
        // 1. Validasi Input (Otomatis return 422 jika gagal)
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'type'       => 'required|in:IN,OUT',
            'weight'     => 'required|numeric|min:0.1',
            'date'       => 'required|date',
            'notes'      => 'nullable|string'
        ]);

        // 2. Database Transaction (Atomic Operation)
        try {
            $result = DB::transaction(function () use ($request) {
                // A. Lock baris produk (PENTING: Mencegah Race Condition)
                // User lain harus antri sampai transaksi ini selesai
                $product = Product::where('id', $request->product_id)->lockForUpdate()->first();

                // B. Cek Stok (Khusus Barang Keluar)
                if ($request->type === 'OUT' && $product->weight < $request->weight) {
                    // Lempar Exception khusus agar ditangkap catch di bawah
                    throw new Exception("Stok berat barang tidak mencukupi! Sisa: {$product->weight} Kg", 400);
                }

                // C. Update Stok Produk
                if ($request->type === 'IN') {
                    $product->weight += $request->weight;
                } else {
                    $product->weight -= $request->weight;
                }
                $product->save();

                // D. Catat History Transaksi
                $trx = Transaction::create([
                    'user_id'    => $request->user()->id,
                    'product_id' => $request->product_id,
                    'type'       => $request->type,
                    'date'       => $request->date,
                    'weight'     => $request->weight,
                    'notes'      => $request->notes
                ]);

                return $trx;
            });

            // 3. Return Sukses (201 Created)
            return response()->json([
                'message' => 'Transaksi berhasil dicatat',
                'data'    => $result
            ], 201);

        } catch (Exception $e) {
            // Tangkap Error Stok Kurang (Code 400)
            if ($e->getCode() === 400) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'data'    => null
                ], 400);
            }

            // Tangkap Error Server Lainnya (Code 500)
            return response()->json([
                'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage(),
                'data'    => null
            ], 500);
        }
    }

    /**
     * GET /transactions/print
     * Status: 200 OK
     */
    public function print(Request $request)
    {
        $type = $request->query('type'); // IN atau OUT

        // Ambil semua data tanpa pagination untuk keperluan cetak
        $data = Transaction::with(['product', 'user']) // Load user juga siapa tau perlu nama admin di laporan
            ->when($type, fn($q) => $q->where('type', $type))
            ->orderBy('date', 'desc')
            ->get();

        return response()->json([
            'message' => 'Data laporan siap dicetak',
            'data'    => $data
        ], 200);
    }
}