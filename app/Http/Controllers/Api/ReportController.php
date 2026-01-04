<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReportController extends Controller
{
    /**
     * GET /dashboard
     * Mengambil ringkasan statistik untuk kartu warna-warni
     * Status: 200 OK
     */
    public function dashboardStats()
    {
        // 1. Total Aset Gudang (Optimized)
        // HINDARI: Product::get()->sum(...) -> Ini bikin RAM server penuh kalau data ribuan.
        // GUNAKAN: DB calculation.
        $totalAsset = Product::sum(DB::raw('weight * price_per_kg'));

        // 2. Pendapatan Bulan Ini
        $currentMonth = Carbon::now()->month;
        $currentYear  = Carbon::now()->year;
        
        $monthlyRevenue = Transaction::where('type', 'OUT')
            ->whereMonth('date', $currentMonth)
            ->whereYear('date', $currentYear) // Pastikan tahunnya juga tahun ini
            ->join('products', 'transactions.product_id', '=', 'products.id')
            ->sum(DB::raw('transactions.weight * products.price_per_kg'));

        // 3. Total Berat Gudang
        $totalWeight = Product::sum('weight');

        // 4. Stok Menipis (Limit < 100 Kg)
        $lowStockQuery = Product::where('weight', '<', 100);
        $lowStockCount = $lowStockQuery->count();
        // Ambil nama dan berat saja biar ringan
        $lowStockItems = $lowStockQuery->take(5)->get(['id', 'name', 'weight', 'color']); 

        return response()->json([
            'message' => 'Statistik dashboard berhasil diambil',
            'data'    => [
                'total_asset'     => (float) $totalAsset,    // Casting ke float biar presisi
                'monthly_revenue' => (float) $monthlyRevenue,
                'total_weight'    => (float) $totalWeight,
                'low_stock_count' => $lowStockCount,
                'low_stock_items' => $lowStockItems
            ]
        ], 200);
    }

    /**
     * GET /charts
     * Mengambil data untuk diagram lingkaran & batang
     * Status: 200 OK
     */
    public function charts(Request $request)
    {
        // Validasi input query string (opsional tapi disarankan)
        $month = $request->query('month', Carbon::now()->month);
        $year  = $request->query('year', Carbon::now()->year);

        // A. Diagram Lingkaran: Top 5 Barang Keluar
        $pieChart = Transaction::select(
                'products.name', 
                DB::raw('SUM(transactions.weight) as total_sold')
            )
            ->join('products', 'transactions.product_id', '=', 'products.id')
            ->where('type', 'OUT')
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->groupBy('products.name')
            ->orderByDesc('total_sold')
            ->limit(5)
            ->get();

        // B. Diagram Batang: Penjualan Mingguan
        // Catatan: WEEK() adalah fungsi MySQL. Jika pakai PostgreSQL ganti logicnya.
        $barChart = Transaction::select(
                DB::raw('WEEK(date) as week_number'), 
                DB::raw('SUM(weight) as total_weight')
            )
            ->where('type', 'OUT')
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->groupBy('week_number')
            ->orderBy('week_number', 'asc') // Urutkan minggu dari awal ke akhir
            ->get();

        // C. Summary Tambahan
        $summary = [
            'total_in'  => Transaction::where('type', 'IN')
                            ->whereMonth('date', $month)
                            ->whereYear('date', $year)
                            ->sum('weight'),
            'total_out' => Transaction::where('type', 'OUT')
                            ->whereMonth('date', $month)
                            ->whereYear('date', $year)
                            ->sum('weight'),
        ];

        return response()->json([
            'message' => 'Data grafik berhasil diambil',
            'data'    => [
                'period' => [
                    'month' => (int) $month,
                    'year'  => (int) $year
                ],
                'pie_chart' => $pieChart,
                'bar_chart' => $barChart,
                'summary'   => $summary
            ]
        ], 200);
    }
}