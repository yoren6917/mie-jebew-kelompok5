<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 30)->unique();
            $table->string('display_name', 80);
            $table->decimal('commission_percentage', 5, 2)->default(0);
            $table->decimal('fixed_fee', 12, 2)->default(0);
            $table->string('store_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('api_ready')->default(false);
            $table->text('integration_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_settings');
    }
};
