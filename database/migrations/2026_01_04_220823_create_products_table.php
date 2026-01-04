<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('name')->index();
            $table->string('color')->nullable(); // Field 'Warna'
            $table->decimal('weight', 10, 2)->default(0); // Total Berat (Kg)
            $table->decimal('price_per_kg', 15, 2); // Harga/Kg
            $table->softDeletes(); // Agar data tidak hilang permanen saat dihapus
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
