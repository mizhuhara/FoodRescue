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
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('payment_method', 50)->nullable()->after('payment_status');
            $table->string('snap_token')->nullable()->after('payment_method');
            $table->text('payment_url')->nullable()->after('snap_token');
            $table->timestamp('paid_at')->nullable()->after('payment_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn(['payment_method', 'snap_token', 'payment_url', 'paid_at']);
        });
    }
};
