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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained(); // Siapa admin yang input
            $table->foreignId('product_id')->constrained();
            $table->enum('type', ['IN', 'OUT'])->index(); // Masuk / Keluar
            $table->date('date')->index(); // Tanggal transaksi
            $table->decimal('weight', 10, 2); // Jumlah (Kg)
            $table->text('notes')->nullable(); // Catatan (Opsional)
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
