<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Gültigkeit je Datei: gesetzt beim Freischalten durch den Admin (sonst gilt
| Upload + expires_after_days aus der Konfiguration).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_files', static function (Blueprint $table): void {
            $table->timestamp('expires_at')->nullable()->after('last_downloaded_at');
        });
    }

    public function down(): void
    {
        Schema::table('order_files', static function (Blueprint $table): void {
            $table->dropColumn('expires_at');
        });
    }
};
