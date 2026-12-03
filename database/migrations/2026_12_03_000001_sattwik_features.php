<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sattwik Foods features (Dec 2026): FAQs, admin-built landing pages, combo
 * offers, product YouTube video, and the "area" field on orders.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question');
            $table->text('answer');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('landing_pages', function (Blueprint $table) {
            $table->id();
            $table->string('name');                       // menu label, e.g. "গাওয়া ঘি"
            $table->string('slug')->unique();             // URL: /{slug}
            $table->boolean('is_active')->default(true);
            $table->boolean('show_in_menu')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            // Hero
            $table->string('kicker')->nullable();         // "Sattwik Foods-এর"
            $table->string('headline');                   // "গাওয়া ঘি"
            $table->string('ribbon')->nullable();         // "স্বাদে ও ঘ্রাণে অতুলনীয়"
            $table->text('points')->nullable();           // one check-mark point per line
            $table->string('hero_image')->nullable();
            // Packs shown on the page (product ids, in order)
            $table->json('product_ids')->nullable();
            // Lower sections
            $table->string('why_title')->nullable();
            $table->text('why_points')->nullable();       // one per line
            $table->string('gallery_title')->nullable();
            $table->json('gallery')->nullable();          // [{image, caption}]
            $table->boolean('show_faq')->default(true);
            // SEO
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_combo')->default(false)->after('is_top_selling');
            $table->string('video_url')->nullable()->after('main_image');
        });

        Schema::create('combo_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('combo_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('area')->nullable()->after('thana');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('area'));
        Schema::dropIfExists('combo_items');
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['is_combo', 'video_url']);
        });
        Schema::dropIfExists('landing_pages');
        Schema::dropIfExists('faqs');
    }
};
