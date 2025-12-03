<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {

            // tambah hanya jika kolom belum ada
            if (!Schema::hasColumn('transactions', 'payment_method')) {
                $table->enum('payment_method', ['midtrans', 'cod'])->default('midtrans')->after('snap_token');
            }

            if (!Schema::hasColumn('transactions', 'payment_status')) {
                $table->enum('payment_status', ['pending', 'unpaid', 'paid', 'failed'])->default('pending')->after('payment_method');
            }

            if (!Schema::hasColumn('transactions', 'status')) {
                $table->enum('status', ['pending', 'processing', 'done', 'cancel'])->default('pending')->after('payment_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn([
                'payment_method',
                'payment_status',
                'status'
            ]);
        });
    }
};
