<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_daily_metrics', function (Blueprint $table) {
            $table->date('date')->primary();
            $table->unsignedInteger('new_users')->default(0);
            $table->unsignedInteger('new_products')->default(0);
            $table->unsignedInteger('orders_created')->default(0);
            $table->unsignedInteger('orders_completed')->default(0);
            $table->unsignedInteger('orders_cancelled')->default(0);
            $table->unsignedInteger('orders_rejected')->default(0);
            $table->unsignedBigInteger('gmv')->default(0);
            $table->unsignedInteger('active_products')->default(0);
            $table->unsignedInteger('out_of_stock_products')->default(0);
            $table->unsignedInteger('pending_orders')->default(0);
            $table->unsignedInteger('active_sellers')->default(0);
            $table->unsignedInteger('open_reports')->default(0);
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->index(['status', 'latitude', 'longitude']);
            $table->index(['status', 'stock']);
            $table->index('created_at');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index('created_at');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->index('created_at');
            $table->index('status');
        });

        Schema::table('order_status_histories', function (Blueprint $table) {
            $table->index(['new_status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('order_status_histories', function (Blueprint $table) {
            $table->dropIndex(['new_status', 'created_at']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
            $table->dropIndex(['status']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['status', 'latitude', 'longitude']);
            $table->dropIndex(['status', 'stock']);
            $table->dropIndex(['created_at']);
        });

        Schema::dropIfExists('analytics_daily_metrics');
    }
};
