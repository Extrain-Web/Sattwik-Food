<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Wholesale catalog: its own sections, products, cart orders and wholesaler logins.
 * Completely separate from the retail products / orders tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Applicant chooses a password when applying; the account is created on approval.
        Schema::table('wholesale_requests', function (Blueprint $table) {
            $table->string('password')->nullable()->after('email');
            $table->unsignedBigInteger('user_id')->nullable()->index()->after('status');
        });

        Schema::create('wholesale_sections', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('wholesale_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wholesale_section_id')->nullable()->constrained('wholesale_sections')->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('brand', 120)->nullable();
            $table->string('sku', 80)->nullable();
            $table->string('size', 60)->nullable();          // e.g. 12 OZ
            $table->string('sales_unit', 20)->default('EA'); // EA, BOX, PACK ...
            $table->unsignedInteger('case_qty')->default(1);  // units in one case
            $table->unsignedInteger('min_cases')->default(1); // minimum cases per order
            $table->decimal('price', 12, 2);                  // price per unit
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->boolean('in_stock')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('wholesale_product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wholesale_product_id')->constrained('wholesale_products')->cascadeOnDelete();
            $table->string('image');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('wholesale_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 30)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('company_name');
            $table->string('phone', 30);
            $table->string('email')->nullable();
            $table->string('city', 100)->nullable();
            $table->text('address');
            $table->text('note')->nullable();
            $table->unsignedInteger('total_cases')->default(0);
            $table->unsignedInteger('total_units')->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->string('status', 20)->default('pending')->index();
            $table->text('admin_note')->nullable();
            $table->timestamps();
        });

        Schema::create('wholesale_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wholesale_order_id')->constrained('wholesale_orders')->cascadeOnDelete();
            $table->foreignId('wholesale_product_id')->nullable()->constrained('wholesale_products')->nullOnDelete();
            $table->string('product_name');
            $table->string('sku', 80)->nullable();
            $table->string('size', 60)->nullable();
            $table->string('sales_unit', 20)->default('EA');
            $table->unsignedInteger('case_qty');
            $table->unsignedInteger('cases');
            $table->unsignedInteger('units');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('subtotal', 14, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wholesale_order_items');
        Schema::dropIfExists('wholesale_orders');
        Schema::dropIfExists('wholesale_product_images');
        Schema::dropIfExists('wholesale_products');
        Schema::dropIfExists('wholesale_sections');
        Schema::table('wholesale_requests', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
            $table->dropColumn(['password', 'user_id']);
        });
    }
};
