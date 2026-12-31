<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_files', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('shop_orders')->cascadeOnDelete();
            $table->string('disk', 50)->default('local');
            $table->string('path');
            // Anzeigename für den Kunden (z. B. „Demo_Snowflake_RadioSonne.zip“).
            $table->string('name');
            $table->unsignedBigInteger('size')->nullable();
            $table->string('mime')->nullable();
            $table->unsignedInteger('download_count')->default(0);
            $table->timestamp('last_downloaded_at')->nullable();
            $table->unsignedBigInteger('uploaded_by')->nullable();
            // Herkunft aus WooCommerce Attach Me (Import).
            $table->string('wp_key')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_files');
    }
};
