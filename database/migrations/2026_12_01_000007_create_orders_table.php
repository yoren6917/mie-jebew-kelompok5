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
            $table->string('order_number', 40)->unique();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('channel', 30)->index();
            $table->string('customer_name', 150);
            $table->string('customer_whatsapp', 30)->index();
            $table->text('delivery_address')->nullable();
            $table->string('fulfillment_method', 30)->default('delivery');
            $table->string('status', 40)->default('baru_masuk')->index();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('delivery_fee', 12, 2)->default(0);
            $table->decimal('additional_fee', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('commission_rate', 5, 2)->default(0);
            $table->decimal('commission_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('net_revenue', 12, 2)->default(0);
            $table->string('payment_method', 30)->default('tunai')->index();
            $table->string('payment_status', 30)->default('pending')->index();
            $table->text('customer_notes')->nullable();
            $table->string('external_reference', 100)->nullable();
            $table->timestamp('ordered_at')->index();
            $table->timestamp('prepared_at')->nullable();
            $table->timestamp('packed_at')->nullable();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
