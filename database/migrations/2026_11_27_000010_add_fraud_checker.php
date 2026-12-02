<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fraud Checker: orders from phones whose earlier parcels came back (status
 * "returned"), or that are on the blocked list, are flagged for review.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // null (clean) | flagged (needs review) | approved | rejected
            $table->string('fraud_status', 20)->nullable()->index();
            $table->text('fraud_reason')->nullable();
            $table->timestamp('fraud_checked_at')->nullable();
            $table->foreignId('fraud_checked_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::create('blocked_phones', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20)->unique(); // normalised 01XXXXXXXXX
            $table->text('reason')->nullable();
            $table->foreignId('blocked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_phones');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('fraud_checked_by');
            $table->dropIndex(['fraud_status']);
            $table->dropColumn(['fraud_status', 'fraud_reason', 'fraud_checked_at']);
        });
    }
};
