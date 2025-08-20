<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pedido_id');   // referencia a pedido de la tienda
            $table->unsignedBigInteger('usuario_id');  // referencia a usuario
            $table->string('gateway')->default('paypal');
            $table->string('order_id')->unique()->nullable();
            $table->string('capture_id')->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 10)->default('USD');
            $table->string('status')->index();
            $table->integer('attempts')->default(0);
            $table->uuid('request_id')->nullable()->unique();
            $table->json('response')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index('pedido_id');
            $table->index('usuario_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
