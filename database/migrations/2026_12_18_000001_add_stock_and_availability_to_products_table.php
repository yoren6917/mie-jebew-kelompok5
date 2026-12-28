<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->unsignedInteger('stock_portions')->default(50)->after('base_price');
            $table->boolean('is_discontinued')->default(false)->after('is_active')->index();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex(['is_discontinued']);
            $table->dropColumn(['stock_portions', 'is_discontinued']);
        });
    }
};
