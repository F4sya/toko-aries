<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('status')->default('paid')->after('change');
            $table->string('midtrans_transaction_id')->nullable()->unique()->after('status');
            $table->string('midtrans_payment_type')->nullable()->after('midtrans_transaction_id');
            $table->text('midtrans_redirect_url')->nullable()->after('midtrans_payment_type');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropUnique(['midtrans_transaction_id']);
            $table->dropColumn([
                'midtrans_transaction_id',
                'midtrans_payment_type',
                'midtrans_redirect_url',
                'status',
            ]);
        });
    }
};
