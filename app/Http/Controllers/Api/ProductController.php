<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * GET /products
     * Status: 200 OK
     */
    public function index(Request $request)
    {
        // Fitur Pencarian 'Cari Barang...'
        $query = Product::with('category');
        
        if ($search = $request->query('search')) {
            $query->where('name', 'like', "%{$search}%");
        }

        // Return 200 (Default, tapi eksplisit lebih baik)
        return response()->json([
            'message' => 'List data barang berhasil diambil',
            'data'    => $query->paginate(10)
        ], 200);
    }

    /**
     * POST /products
     * Status: 201 Created (Standar untuk data baru)
     */
    public function store(Request $request)
    {
        // Jika validasi gagal, Laravel otomatis return 422 Unprocessable Entity
        // Jadi kita tidak perlu try-catch untuk validasi standar
        $validated = $request->validate([
            'name'         => 'required|string|max:255',
            'category_id'  => 'required|exists:categories,id',
            'color'        => 'nullable|string',
            'weight'       => 'required|numeric|min:0',
            'price_per_kg' => 'required|numeric|min:0',
        ]);

        // Simpan ke variabel agar bisa dikembalikan ke frontend
        $product = Product::create($validated);

        return response()->json([
            'message' => 'Barang berhasil ditambahkan',
            'data'    => $product
        ], 201); // <--- PENTING: Gunakan 201 untuk Create
    }

    /**
     * PUT /products/{id}
     * Status: 200 OK
     */
    public function update(Request $request, Product $product)
    {
        // Validasi input update (opsional: tambahkan validasi di sini jika perlu)
        $validated = $request->validate([
            'name'         => 'sometimes|string|max:255',
            'category_id'  => 'sometimes|exists:categories,id',
            'weight'       => 'sometimes|numeric|min:0',
            'price_per_kg' => 'sometimes|numeric|min:0',
             // 'sometimes' berarti validasi jalan HANYA jika field tersebut dikirim
        ]);

        // Update data
        $product->update($request->all());

        return response()->json([
            'message' => 'Barang berhasil diperbarui',
            'data'    => $product->fresh() // Mengambil data terbaru dari DB setelah update
        ], 200);
    }

    /**
     * DELETE /products/{id}
     * Status: 200 OK
     */
    public function destroy(Product $product)
    {
        $product->delete(); // Soft Delete

        return response()->json([
            'message' => 'Barang berhasil dihapus',
            'data'    => null // Tidak ada data yang dikembalikan
        ], 200); 
    }
}