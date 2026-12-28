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
    Schema::table('subscriptions', function (Blueprint $table) {
        $table->index(['stock_id', 'operator', 'triggered_at', 'target_price'], 'subs_matching_idx');
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
        $table->dropIndex('subs_matching_idx');
    });
    }
};
