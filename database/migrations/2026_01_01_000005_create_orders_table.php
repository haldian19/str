<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('source', 20)->default('staff');
            $table->string('customer_name', 80)->default('Pelanggan');
            $table->string('customer_phone', 24)->nullable();
            $table->unsignedInteger('subtotal')->default(0);
            $table->unsignedInteger('tax')->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->unsignedInteger('total')->default(0);
            $table->string('payment_method', 20)->default('QRIS');
            $table->unsignedInteger('cash_paid')->nullable();
            $table->unsignedInteger('change_amount')->nullable();
            $table->string('status', 30)->default('pending_verification');
            $table->string('payment_proof_path', 255)->nullable();
            $table->string('note', 200)->nullable();
            $table->string('cashier_name', 80)->nullable();
            $table->string('verified_by', 80)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('created_at');
            $table->index('customer_phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
