<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        if (! Schema::hasIndex('products', 'products_category_status_created_index')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->index(['category_id', 'status', 'created_at'], 'products_category_status_created_index')->online();
            });
        }

        if (! Schema::hasIndex('product_specs', 'product_specs_product_sort_index')) {
            Schema::table('product_specs', function (Blueprint $table): void {
                $table->index(['product_id', 'sort_order'], 'product_specs_product_sort_index')->online();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasIndex('product_specs', 'product_specs_product_sort_index')) {
            Schema::table('product_specs', function (Blueprint $table): void {
                $table->dropIndex('product_specs_product_sort_index');
            });
        }

        if (Schema::hasIndex('products', 'products_category_status_created_index')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->dropIndex('products_category_status_created_index');
            });
        }
    }
};
