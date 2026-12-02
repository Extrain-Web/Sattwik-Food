<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Wholesale enquiries sent from the public /wholesale form. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wholesale_requests', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 30);
            $table->string('whatsapp', 30)->nullable();
            $table->string('company_name');
            $table->string('website')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('trade_license_path')->nullable();   // private disk (storage/app/private)
            $table->string('trade_license_name')->nullable();   // original file name
            $table->text('message')->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending | approved | rejected
            $table->text('admin_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wholesale_requests');
    }
};
