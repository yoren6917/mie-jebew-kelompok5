<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->string('gateway_provider', 50)->nullable()->after('method');
            $table->string('gateway_reference', 120)->nullable()->after('reference_number');
            $table->text('qris_payload')->nullable()->after('gateway_reference');
            $table->string('qris_image_url', 500)->nullable()->after('qris_payload');
            $table->timestamp('qris_expires_at')->nullable()->after('qris_image_url');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropColumn([
                'gateway_provider',
                'gateway_reference',
                'qris_payload',
                'qris_image_url',
                'qris_expires_at',
            ]);
        });
    }
};
