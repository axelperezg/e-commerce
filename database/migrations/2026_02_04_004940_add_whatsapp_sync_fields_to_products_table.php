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
        Schema::table('products', function (Blueprint $table) {
            $table->string('whatsapp_product_id')->nullable()->after('stock')->index();
            $table->timestamp('last_synced_at')->nullable()->after('whatsapp_product_id');
            $table->enum('sync_status', ['pending', 'synced', 'failed'])->nullable()->after('last_synced_at');
            $table->text('sync_error_message')->nullable()->after('sync_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['whatsapp_product_id']);
            $table->dropColumn(['whatsapp_product_id', 'last_synced_at', 'sync_status', 'sync_error_message']);
        });
    }
};
